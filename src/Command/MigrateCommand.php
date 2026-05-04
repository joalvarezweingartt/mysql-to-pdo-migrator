<?php

declare(strict_types=1);

namespace Neuraldev\MysqlToPdo\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Neuraldev\MysqlToPdo\Analyzer\LegacyMysqlAnalyzer;
use Neuraldev\MysqlToPdo\Report\ReportGenerator;

class MigrateCommand extends Command
{
    protected static $defaultName = 'migrate';

    protected function configure(): void
    {
        $this
            ->setDescription('Analyze and migrate legacy mysql_*/mysqli_* code to PDO')
            ->addArgument('path', InputArgument::REQUIRED, 'File or directory to analyze')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show changes without modifying files')
            ->addOption('apply', null, InputOption::VALUE_NONE, 'Apply migrations')
            ->addOption('report', null, InputOption::VALUE_REQUIRED, 'Generate HTML report file');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $path = $input->getArgument('path');
        $analyzer = new LegacyMysqlAnalyzer();

        if (is_file($path)) {
            $issues = $analyzer->analyzeFile($path);
            $results = [$path => $issues];
        } elseif (is_dir($path)) {
            $results = $analyzer->analyzeDirectory($path);
        } else {
            $io->error("Path not found: {$path}");
            return Command::FAILURE;
        }

        $totalIssues = 0;
        $totalFiles = count($results);
        $highRisk = 0;

        foreach ($results as $file => $issues) {
            $totalIssues += count($issues);
            foreach ($issues as $issue) {
                if ($issue['risk'] === 'HIGH') {
                    $highRisk++;
                }
            }
        }

        $io->title('MySQL to PDO Migration Analysis');
        $io->section('Summary');
        $io->listing([
            "Files analyzed: {$totalFiles}",
            "Issues found: {$totalIssues}",
            "High risk: {$highRisk}",
        ]);

        $io->section('Per-File Report');
        foreach ($results as $file => $issues) {
            $relative = str_replace(getcwd(), '.', $file);
            $io->writeln("<comment>{$relative}</comment>");

            foreach ($issues as $issue) {
                $riskTag = match ($issue['risk']) {
                    'HIGH' => 'error',
                    'MEDIUM' => 'comment',
                    default => 'info',
                };
                $io->writeln("  Line {$issue['line']}: <{$riskTag}>{$issue['function']}()</{$riskTag}> → {$issue['replacement']}");
            }
            $io->writeln('');
        }

        // Generate report if requested
        if ($reportPath = $input->getOption('report')) {
            $generator = new ReportGenerator();
            $generator->generateHtmlReport($results, $reportPath);
            $io->success("Report generated: {$reportPath}");
        }

        if ($input->getOption('dry-run') || !$input->getOption('apply')) {
            $io->warning('Dry-run mode: no files were modified. Use --apply to apply migrations.');
        }

        if ($totalIssues === 0) {
            $io->success('No legacy MySQL calls found. Codebase is clean!');
        }

        return Command::SUCCESS;
    }
}
