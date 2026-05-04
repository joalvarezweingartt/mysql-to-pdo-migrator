<?php

declare(strict_types=1);

namespace Neuraldev\MysqlToPdo\Analyzer;

use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;

/**
 * Analyzes PHP files for legacy mysql_* and mysqli_* function calls.
 */
class LegacyMysqlAnalyzer
{
    /** @var array<string, string> Mapeo de funciones legacy a PDO equivalentes */
    private const FUNCTION_MAP = [
        'mysql_connect'             => 'new PDO(...)',
        'mysql_pconnect'            => 'new PDO(...)',
        'mysql_select_db'           => 'PDO::exec("USE dbname")',
        'mysql_query'               => 'PDO::query() / PDO::prepare()',
        'mysql_unbuffered_query'    => 'PDO::query()',
        'mysql_db_query'            => 'PDO::query()',
        'mysql_fetch_array'         => 'PDOStatement::fetch()',
        'mysql_fetch_assoc'         => 'PDOStatement::fetch(PDO::FETCH_ASSOC)',
        'mysql_fetch_row'           => 'PDOStatement::fetch(PDO::FETCH_NUM)',
        'mysql_fetch_object'        => 'PDOStatement::fetch(PDO::FETCH_OBJ)',
        'mysql_num_rows'            => 'PDOStatement::rowCount()',
        'mysql_affected_rows'       => 'PDOStatement::rowCount()',
        'mysql_insert_id'           => 'PDO::lastInsertId()',
        'mysql_real_escape_string'  => 'PDO::quote() / Prepared Statements',
        'mysql_escape_string'       => 'PDO::quote() / Prepared Statements',
        'mysql_error'               => 'PDO::errorInfo()',
        'mysql_errno'               => 'PDO::errorCode()',
        'mysql_close'               => '(No equivalent — PDO closes on destruct)',
        'mysql_free_result'         => '(No equivalent — PDO frees on destruct)',
        'mysql_data_seek'           => 'PDOStatement::fetch(PDO::FETCH_ORIGIN)',
        'mysql_num_fields'          => 'PDOStatement::columnCount()',
        'mysql_fetch_field'         => 'PDOStatement::getColumnMeta()',
        'mysql_list_tables'         => 'SHOW TABLES via PDO::query()',
        'mysql_list_dbs'            => 'SHOW DATABASES via PDO::query()',
        'mysql_list_fields'         => 'SHOW COLUMNS via PDO::query()',
        'mysqli_connect'            => 'new PDO(...)',
        'mysqli_query'              => 'PDO::query()',
        'mysqli_fetch_array'        => 'PDOStatement::fetch()',
        'mysqli_fetch_assoc'        => 'PDOStatement::fetch(PDO::FETCH_ASSOC)',
        'mysqli_fetch_row'          => 'PDOStatement::fetch(PDO::FETCH_NUM)',
        'mysqli_real_escape_string' => 'PDO::quote() / Prepared Statements',
        'mysqli_num_rows'           => 'PDOStatement::rowCount()',
        'mysqli_affected_rows'      => 'PDOStatement::rowCount()',
        'mysqli_insert_id'          => 'PDO::lastInsertId()',
        'mysqli_error'              => 'PDO::errorInfo()',
        'mysqli_close'              => '(No equivalent — PDO closes on destruct)',
    ];

    /** @var array<int, array{line: int, function: string, replacement: string, risk: string}> */
    private array $issues = [];

    /**
     * Analyze a single PHP file for legacy MySQL calls.
     *
     * @param string $filePath Ruta absoluta al archivo PHP
     * @return array<int, array{line: int, function: string, replacement: string, risk: string}>
     */
    public function analyzeFile(string $filePath): array
    {
        $this->issues = [];

        if (!file_exists($filePath)) {
            throw new \RuntimeException("File not found: {$filePath}");
        }

        $code = file_get_contents($filePath);

        if ($code === false) {
            throw new \RuntimeException("Cannot read file: {$filePath}");
        }

        $parser = (new ParserFactory())->createForNewestSupportedVersion();

        try {
            $ast = $parser->parse($code);
        } catch (\PhpParser\Error $e) {
            throw new \RuntimeException("Parse error in {$filePath}: " . $e->getMessage());
        }

        if ($ast === null) {
            return [];
        }

        $traverser = new NodeTraverser();
        $visitor = new class($this->issues) extends NodeVisitorAbstract {
            /** @var array */
            private array &$issues;

            public function __construct(array &$issues)
            {
                $this->issues = &$issues;
            }

            public function leaveNode(Node $node): void
            {
                if ($node instanceof Node\Expr\FuncCall && $node->name instanceof Node\Name) {
                    $functionName = strtolower($node->name->toString());

                    if (isset(self::FUNCTION_MAP[$functionName])) {
                        $risk = $this->assessRisk($functionName, $node);

                        $this->issues[] = [
                            'line'        => $node->getLine(),
                            'function'    => $functionName,
                            'replacement' => self::FUNCTION_MAP[$functionName],
                            'risk'        => $risk,
                        ];
                    }
                }
            }

            private function assessRisk(string $function, Node $node): string
            {
                // High risk: SQL injection vectors
                if (in_array($function, ['mysql_query', 'mysqli_query', 'mysql_db_query'])) {
                    return 'HIGH';
                }
                if (in_array($function, ['mysql_connect', 'mysql_pconnect', 'mysqli_connect'])) {
                    return 'HIGH';
                }
                if ($function === 'mysql_real_escape_string') {
                    return 'MEDIUM';
                }
                return 'LOW';
            }
        };

        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        return $this->issues;
    }

    /**
     * Analyze an entire directory recursively.
     *
     * @return array<string, array> Archivo => lista de issues
     */
    public function analyzeDirectory(string $dirPath): array
    {
        $results = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dirPath, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $issues = $this->analyzeFile($file->getPathname());

            if (!empty($issues)) {
                $results[$file->getPathname()] = $issues;
            }
        }

        return $results;
    }

    /**
     * Check if a specific file contains SQL injection risks.
     */
    public function hasSqlInjectionRisk(string $filePath): bool
    {
        $issues = $this->analyzeFile($filePath);

        foreach ($issues as $issue) {
            if ($issue['risk'] === 'HIGH' && str_contains($issue['function'], 'query')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get total count of detected legacy function calls.
     */
    public static function getLegacyFunctionCount(): int
    {
        return count(self::FUNCTION_MAP);
    }
}
