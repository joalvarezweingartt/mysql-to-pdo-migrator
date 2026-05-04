<?php

declare(strict_types=1);

use Neuraldev\MysqlToPdo\Analyzer\LegacyMysqlAnalyzer;

beforeEach(function () {
    $this->analyzer = new LegacyMysqlAnalyzer();
    $this->fixturesDir = __DIR__ . '/../fixtures';
});

test('detects mysql_connect in a file', function () {
    $fixture = $this->fixturesDir . '/legacy_login.php';

    if (!file_exists($fixture)) {
        $this->markTestSkipped('Fixture not found');
    }

    $issues = $this->analyzer->analyzeFile($fixture);

    expect($issues)->not->toBeEmpty();
    expect($issues[0]['function'])->toContain('mysql_');
});

test('clean file returns empty issues', function () {
    $fixture = $this->fixturesDir . '/clean_pdo.php';

    if (!file_exists($fixture)) {
        $this->markTestSkipped('Fixture not found');
    }

    $issues = $this->analyzer->analyzeFile($fixture);

    expect($issues)->toBeEmpty();
});

test('analyzer function map contains mysql_* functions', function () {
    $count = LegacyMysqlAnalyzer::getLegacyFunctionCount();

    expect($count)->toBeGreaterThan(10);
});

test('throws exception for non-existent file', function () {
    $this->analyzer->analyzeFile('/nonexistent/file.php');
})->throws(\RuntimeException::class);
