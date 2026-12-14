<?php

declare(strict_types=1);

namespace Test\XRechnung;

use DOMXPath;
use DOMDocument;
use RuntimeException;
use PHPUnit\Framework\TestCase;
use XInvoice\Builder\DocumentBuilder;
use PHPUnit\Framework\Attributes\Test;
use Test\XRechnung\Fixture\SampleInvoices;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Validates documents written by the model with the KoSIT validator and the XRechnung configuration: UBL 2.1 XML
 * schema, EN 16931 Schematron and XRechnung Schematron.
 *
 * The validator is not part of the repository. Install it with `scripts/install-kosit-validator.sh`, or point
 * KOSIT_VALIDATOR_JAR and KOSIT_VALIDATOR_SCENARIOS to an installation. Without it, or without java, the tests are
 * skipped.
 */
class KositValidationTest extends TestCase
{

    private const string TOOLS = __DIR__ . '/../../tools/kosit/';
    private const string REPORT_NS = 'http://www.xoev.de/de/validator/varl/1';
    private const string SCENARIO_NS = 'http://www.xoev.de/de/validator/framework/1/scenarios';

    /**
     * @var array<string, DOMXPath>|null Reports by document name, created once for all tests.
     */
    private static ?array $reports = null;

    private static ?string $skipReason = null;

    /**
     * @return iterable<string, array{string}>
     */
    public static function documents() : iterable
    {
        yield 'XRechnung test suite 02.05a' => ['testSuite0205a'];
        yield 'education, exempt' => ['educationExempt'];
        yield 'most optional groups' => ['full'];
        yield 'credit note' => ['creditNote'];
        yield 'reverse charge' => ['reverseCharge'];
    }

    #[Test]
    #[DataProvider('documents')]
    public function isAcceptedByTheXRechnungValidator(string $document) : void
    {
        $report = self::reports()[$document] ?? null;
        if (self::$skipReason !== null) {
            $this->markTestSkipped(self::$skipReason);
        }
        $this->assertNotNull($report, 'No report for ' . $document);

        $scenario = $report->evaluate('string(/rep:report/rep:scenarioMatched/s:scenario/s:name)');
        $this->assertStringContainsString('XRechnung', $scenario, 'Validated with the wrong scenario.');

        $messages = [];
        foreach ($report->query('//rep:message[@level = "error" or @level = "warning"]') as $message) {
            $messages[] = sprintf(
                '%s %s: %s',
                $message->getAttribute('level'),
                $message->getAttribute('code'),
                preg_replace('/\s+/', ' ', trim($message->textContent))
            );
        }
        $this->assertSame([], $messages, 'The validator reports errors or warnings.');
        $this->assertSame(1.0, $report->evaluate('count(/rep:report/rep:assessment/rep:accept)'), 'The document is rejected.');
    }

    /**
     * Writes all documents and validates them in one run of the validator.
     *
     * @return array<string, DOMXPath>
     */
    private static function reports() : array
    {
        if (self::$reports !== null) {
            return self::$reports;
        }
        self::$reports = [];

        $jar = getenv('KOSIT_VALIDATOR_JAR') ?: (glob(self::TOOLS . 'validator-*-standalone.jar')[0] ?? null);
        $scenarios = getenv('KOSIT_VALIDATOR_SCENARIOS') ?: self::TOOLS . 'configuration/scenarios.xml';
        // The validator cannot resolve paths that contain "..".
        $jar = $jar === null ? false : realpath($jar);
        $scenarios = realpath($scenarios);
        if ($jar === false || $scenarios === false) {
            self::$skipReason = 'KoSIT validator not installed, see scripts/install-kosit-validator.sh.';
            return [];
        }
        exec('command -v java', $output, $status);
        if ($status !== 0) {
            self::$skipReason = 'java is not available.';
            return [];
        }

        $directory = sys_get_temp_dir() . '/xrechnung-validation-' . bin2hex(random_bytes(4));
        mkdir($directory . '/out', 0777, true);

        try {
            $files = [];
            foreach (self::documents() as [$name]) {
                $file = $directory . '/' . $name . '.xml';
                file_put_contents($file, new DocumentBuilder()->build(self::build($name)));
                $files[$name] = $file;
            }

            $command = sprintf(
                'java -jar %s -s %s -r %s -o %s %s 2>&1',
                escapeshellarg($jar),
                escapeshellarg($scenarios),
                escapeshellarg(dirname($scenarios)),
                escapeshellarg($directory . '/out'),
                implode(' ', array_map('escapeshellarg', $files))
            );
            exec($command, $log);

            foreach ($files as $name => $file) {
                $reportFile = $directory . '/out/' . $name . '-report.xml';
                if (!is_file($reportFile)) {
                    throw new RuntimeException("The validator wrote no report for $name:\n" . implode("\n", $log));
                }
                $document = new DOMDocument();
                $document->load($reportFile);
                $xpath = new DOMXPath($document);
                $xpath->registerNamespace('rep', self::REPORT_NS);
                $xpath->registerNamespace('s', self::SCENARIO_NS);
                self::$reports[$name] = $xpath;
            }
        } finally {
            self::remove($directory);
        }

        return self::$reports;
    }

    /**
     * Deletes the generated documents and reports; the parsed reports stay in memory.
     */
    private static function remove(string $path) : void
    {
        if (is_dir($path) && !is_link($path)) {
            foreach (scandir($path) as $entry) {
                if ($entry !== '.' && $entry !== '..') {
                    self::remove($path . '/' . $entry);
                }
            }
            rmdir($path);
        } elseif (file_exists($path) || is_link($path)) {
            unlink($path);
        }
    }

    private static function build(string $name) : object
    {
        if ($name !== 'testSuite0205a') {
            return SampleInvoices::$name();
        }

        $resource = new DOMDocument();
        $resource->load(__DIR__ . '/../resources/02.05a-INVOICE_ubl.xml');
        $xpath = new DOMXPath($resource);
        $xpath->registerNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');

        return SampleInvoices::testSuite0205a($xpath->evaluate('string(//cbc:EmbeddedDocumentBinaryObject)'));
    }

}
