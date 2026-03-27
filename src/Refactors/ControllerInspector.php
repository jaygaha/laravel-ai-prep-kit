<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Refactors;

use JayGaha\AiPrepKit\Data\ControllerInspection;
use JayGaha\AiPrepKit\Data\ControllerMethodInfo;
use JayGaha\AiPrepKit\Data\ValidationRuleInfo;
use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Case_;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\While_;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use Symfony\Component\Finder\Finder;

class ControllerInspector
{
    /**
     * Inspect all controller files and return inspection results.
     *
     * @param  array<string>  $paths
     * @param  array<string>  $exclude
     * @return array<ControllerInspection>
     */
    public function inspect(string $basePath, array $paths = ['app/Http/Controllers'], array $exclude = []): array
    {
        $files = $this->findPhpFiles($basePath, $paths, $exclude);
        $results = [];

        foreach ($files as $file) {
            $inspection = $this->inspectFile($file->getRealPath());
            if ($inspection !== null) {
                $results[] = $inspection;
            }
        }

        return $results;
    }

    public function inspectFile(string $filePath): ?ControllerInspection
    {
        $code = file_get_contents($filePath);
        if ($code === false) {
            return null;
        }

        $parser = (new ParserFactory)->createForNewestSupportedVersion();

        try {
            $ast = $parser->parse($code);
        } catch (Error) {
            return null;
        }

        if ($ast === null) {
            return null;
        }

        $nodeFinder = new NodeFinder;

        // Collect use statements for type resolution
        $useMap = $this->buildUseMap($ast, $nodeFinder);

        // Find namespace
        /** @var Node\Stmt\Namespace_|null $namespaceNode */
        $namespaceNode = $nodeFinder->findFirstInstanceOf($ast, Node\Stmt\Namespace_::class);
        $namespace = $namespaceNode?->name?->toString();

        // Find class
        /** @var Class_|null $classNode */
        $classNode = $nodeFinder->findFirstInstanceOf($ast, Class_::class);
        if ($classNode === null || $classNode->name === null) {
            return null;
        }

        // Skip abstract classes
        if ($classNode->isAbstract()) {
            return null;
        }

        // Check if it extends Controller (or any class — be permissive for controllers in the Controllers directory)
        $className = $classNode->name->toString();

        // Analyze each method
        $methods = [];
        foreach ($classNode->getMethods() as $method) {
            $methodName = $method->name->toString();

            // Skip magic methods except __invoke
            if (str_starts_with($methodName, '__') && $methodName !== '__invoke') {
                continue;
            }

            $methodInfo = $this->analyzeMethod($method, $useMap, $nodeFinder);
            if ($methodInfo !== null) {
                $methods[] = $methodInfo;
            }
        }

        return new ControllerInspection(
            filePath: $filePath,
            className: $className,
            namespace: $namespace,
            methods: $methods,
        );
    }

    /**
     * @param  array<string, string>  $useMap
     */
    protected function analyzeMethod(ClassMethod $method, array $useMap, NodeFinder $nodeFinder): ?ControllerMethodInfo
    {
        $methodName = $method->name->toString();
        $lineNumber = $method->getStartLine();
        $lineCount = $method->getEndLine() - $method->getStartLine() + 1;
        $isInvokable = $methodName === '__invoke';

        // Detect Request type in parameters
        $usesRawRequest = false;
        $hasFormRequest = false;
        $requestVarName = null;

        foreach ($method->params as $param) {
            if ($param->type === null) {
                continue;
            }

            $typeName = $this->resolveTypeName($param->type, $useMap);
            if ($typeName === null) {
                continue;
            }

            if ($typeName === 'Illuminate\\Http\\Request' || $typeName === 'Request') {
                $usesRawRequest = true;
                if ($param->var instanceof Node\Expr\Variable && is_string($param->var->name)) {
                    $requestVarName = $param->var->name;
                }
            } elseif (str_contains($typeName, 'Request') && $typeName !== 'Illuminate\\Http\\Request') {
                $hasFormRequest = true;
            }
        }

        // Calculate complexity
        $complexityScore = $this->calculateComplexity($method, $nodeFinder);

        // Count Eloquent calls
        $eloquentCallCount = $this->countEloquentCalls($method, $nodeFinder);

        // Extract validation rules
        $inferredRules = [];
        $validationCallCount = 0;

        if ($method->stmts !== null) {
            $validationData = $this->extractValidationRules($method->stmts, $nodeFinder, $requestVarName);
            $inferredRules = $validationData['rules'];
            $validationCallCount = $validationData['count'];
        }

        return new ControllerMethodInfo(
            methodName: $methodName,
            lineNumber: $lineNumber,
            lineCount: $lineCount,
            usesRawRequest: $usesRawRequest,
            hasFormRequest: $hasFormRequest,
            complexityScore: $complexityScore,
            eloquentCallCount: $eloquentCallCount,
            validationCallCount: $validationCallCount,
            inferredRules: $inferredRules,
            isInvokable: $isInvokable,
        );
    }

    /**
     * @param  array<string, string>  $useMap
     */
    protected function resolveTypeName(Node $type, array $useMap): ?string
    {
        if ($type instanceof Name) {
            $shortName = $type->getLast();

            // Check use map for FQCN resolution
            if (isset($useMap[$shortName])) {
                return $useMap[$shortName];
            }

            return $shortName;
        }

        return null;
    }

    protected function calculateComplexity(ClassMethod $method, NodeFinder $nodeFinder): int
    {
        if ($method->stmts === null) {
            return 1;
        }

        $complexity = 1; // Base complexity

        $nodes = $nodeFinder->find($method->stmts, function (Node $node): bool {
            return $node instanceof If_
                || $node instanceof ElseIf_
                || $node instanceof Case_
                || $node instanceof Foreach_
                || $node instanceof For_
                || $node instanceof While_
                || $node instanceof Catch_
                || $node instanceof BooleanAnd
                || $node instanceof BooleanOr
                || $node instanceof Ternary
                || $node instanceof Match_;
        });

        $complexity += count($nodes);

        return $complexity;
    }

    protected function countEloquentCalls(ClassMethod $method, NodeFinder $nodeFinder): int
    {
        if ($method->stmts === null) {
            return 0;
        }

        $count = 0;

        // Count static calls on DB facade and common model methods
        $staticCalls = $nodeFinder->findInstanceOf($method->stmts, StaticCall::class);
        foreach ($staticCalls as $call) {
            /** @var StaticCall $call */
            if ($call->class instanceof Name) {
                $name = $call->class->getLast();
                if ($name === 'DB') {
                    $count++;
                }
            }
        }

        // Count method calls for Eloquent operations
        $eloquentMethods = ['save', 'create', 'update', 'delete', 'destroy', 'find', 'findOrFail', 'where', 'get', 'first', 'firstOrFail', 'all', 'paginate'];
        $methodCalls = $nodeFinder->findInstanceOf($method->stmts, MethodCall::class);
        foreach ($methodCalls as $call) {
            /** @var MethodCall $call */
            if ($call->name instanceof Identifier && in_array($call->name->toString(), $eloquentMethods, true)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  array<Node\Stmt>  $stmts
     * @return array{rules: array<ValidationRuleInfo>, count: int}
     */
    protected function extractValidationRules(array $stmts, NodeFinder $nodeFinder, ?string $requestVarName): array
    {
        $rules = [];
        $count = 0;

        // Find $request->validate([...]) calls
        $methodCalls = $nodeFinder->findInstanceOf($stmts, MethodCall::class);
        foreach ($methodCalls as $call) {
            /** @var MethodCall $call */
            if (! ($call->name instanceof Identifier) || $call->name->toString() !== 'validate') {
                continue;
            }

            // Check if it's called on the request variable
            if ($requestVarName !== null && $call->var instanceof Node\Expr\Variable && $call->var->name === $requestVarName) {
                $count++;
                $firstArg = $call->args[0] ?? null;
                if ($firstArg instanceof Node\Arg && $firstArg->value instanceof Array_) {
                    $rules = array_merge($rules, $this->extractRulesFromArray($firstArg->value, 'validate_call'));
                }
            }
        }

        // Find Validator::make($request->all(), [...]) calls
        $staticCalls = $nodeFinder->findInstanceOf($stmts, StaticCall::class);
        foreach ($staticCalls as $call) {
            /** @var StaticCall $call */
            if ($call->class instanceof Name && $call->class->getLast() === 'Validator' && $call->name instanceof Identifier && $call->name->toString() === 'make') {
                $count++;
                $secondArg = $call->args[1] ?? null;
                if ($secondArg instanceof Node\Arg && $secondArg->value instanceof Array_) {
                    $rules = array_merge($rules, $this->extractRulesFromArray($secondArg->value, 'validator_make'));
                }
            }
        }

        return ['rules' => $rules, 'count' => $count];
    }

    /**
     * @return array<ValidationRuleInfo>
     */
    protected function extractRulesFromArray(Array_ $array, string $source): array
    {
        $rules = [];

        foreach ($array->items as $item) {
            if ($item === null || ! $item->key instanceof String_) {
                continue;
            }

            $field = $item->key->value;

            if ($item->value instanceof String_) {
                $rules[] = new ValidationRuleInfo(
                    field: $field,
                    rules: $item->value->value,
                    source: $source,
                );
            } elseif ($item->value instanceof Array_) {
                // Array of rules: ['required', 'string', 'max:255']
                $ruleParts = [];
                foreach ($item->value->items as $ruleItem) {
                    if ($ruleItem === null || ! $ruleItem->value instanceof String_) {
                        continue;
                    }
                    $ruleParts[] = $ruleItem->value->value;
                }
                if (! empty($ruleParts)) {
                    $rules[] = new ValidationRuleInfo(
                        field: $field,
                        rules: implode('|', $ruleParts),
                        source: $source,
                    );
                }
            }
        }

        return $rules;
    }

    /**
     * Build a map of short class name to FQCN from use statements.
     *
     * @param  array<Node\Stmt>  $ast
     * @return array<string, string>
     */
    protected function buildUseMap(array $ast, NodeFinder $nodeFinder): array
    {
        $map = [];

        $useStatements = $nodeFinder->findInstanceOf($ast, Node\Stmt\Use_::class);
        foreach ($useStatements as $useStmt) {
            foreach ($useStmt->uses as $useItem) {
                $fqcn = $useItem->name->toString();
                $alias = $useItem->alias?->toString() ?? $useItem->name->getLast();
                $map[$alias] = $fqcn;
            }
        }

        return $map;
    }

    /**
     * @param  array<string>  $paths
     * @param  array<string>  $exclude
     */
    protected function findPhpFiles(string $basePath, array $paths, array $exclude): Finder
    {
        $absolutePaths = array_map(
            fn (string $path) => "$basePath/".ltrim($path, '/'),
            $paths,
        );

        $existingPaths = array_filter($absolutePaths, is_dir(...));

        if (empty($existingPaths)) {
            // Return empty finder if no controller directories exist
            return (new Finder)->in($basePath)->name('*.php')->depth(0)->files()->filter(fn () => false);
        }

        $finder = (new Finder)
            ->in($existingPaths)
            ->name('*.php')
            ->files();

        foreach ($exclude as $dir) {
            $finder->notPath($dir);
        }

        return $finder;
    }
}
