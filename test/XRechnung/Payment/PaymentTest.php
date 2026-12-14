<?php

declare(strict_types=1);

namespace Test\XRechnung\Payment;

use DOMXPath;
use DOMDocument;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use XInvoice\Mapping\XInvoiceRoot;
use XInvoice\Builder\DocumentBuilder;
use XInvoice\XRechnung\Type\Amount;
use XInvoice\Mapping\XInvoiceNamespace;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\DataProvider;
use XInvoice\XRechnung\Payment\CardAccount;
use XInvoice\XRechnung\Payment\PaymentMeans;
use XInvoice\XRechnung\Payment\PaymentTerms;
use XInvoice\XRechnung\Payment\PaymentMandate;
use XInvoice\XRechnung\Payment\FinancialAccount;
use XInvoice\XRechnung\Payment\LegalMonetaryTotal;

class PaymentTest extends TestCase
{

    public const string UBL = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';
    public const string CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    public const string CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    /**
     * Builds a minimal document holding the given objects and returns an XPath on it.
     *
     * @param   list<object>  $members
     */
    private function build(array $members) : DOMXPath
    {
        $root = new #[XInvoiceRoot(name: 'Invoice')]
            #[XInvoiceNamespace(uri: PaymentTest::UBL)]
            #[XInvoiceNamespace(uri: PaymentTest::CAC, prefix: 'cac')]
            #[XInvoiceNamespace(uri: PaymentTest::CBC, prefix: 'cbc')]
            class {
                public array $members = [];
            };
        $root->members = $members;

        $document = new DOMDocument();
        $this->assertTrue($document->loadXML(new DocumentBuilder()->build($root)));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('ubl', self::UBL);
        $xpath->registerNamespace('cac', self::CAC);
        $xpath->registerNamespace('cbc', self::CBC);

        return $xpath;
    }

    /**
     * @return list<string>
     */
    private function childNames(DOMXPath $xpath, string $query) : array
    {
        $names = [];
        foreach ($xpath->query($query . '/*') as $child) {
            $names[] = $child->nodeName;
        }

        return $names;
    }

    #[Test]
    public function writesCreditTransferLikeTheReferenceInvoice() : void
    {
        $xpath = $this->build([
            new PaymentMeans(
                code: '58',
                paymentId: 'Deb. 12345 / Fact. 9876543',
                payeeFinancialAccount: new FinancialAccount('DE75512108001245126199', '[Payment account name]', '[BIC]'),
            ),
        ]);

        $this->assertSame(['cac:PaymentMeans'], $this->childNames($xpath, '/ubl:Invoice'));
        $this->assertSame(
            ['cbc:PaymentMeansCode', 'cbc:PaymentID', 'cac:PayeeFinancialAccount'],
            $this->childNames($xpath, '/ubl:Invoice/cac:PaymentMeans')
        );
        $this->assertSame(
            ['cbc:ID', 'cbc:Name', 'cac:FinancialInstitutionBranch'],
            $this->childNames($xpath, '/ubl:Invoice/cac:PaymentMeans/cac:PayeeFinancialAccount')
        );
        $this->assertSame('58', $xpath->evaluate('string(/ubl:Invoice/cac:PaymentMeans/cbc:PaymentMeansCode)'));
        $this->assertSame(0.0, $xpath->evaluate('count(/ubl:Invoice/cac:PaymentMeans/cbc:PaymentMeansCode/@name)'));
        $this->assertSame(
            '[BIC]',
            $xpath->evaluate('string(/ubl:Invoice/cac:PaymentMeans/cac:PayeeFinancialAccount/cac:FinancialInstitutionBranch/cbc:ID)')
        );
    }

    #[Test]
    public function writesAllPaymentMeansElementsInSchemaOrder() : void
    {
        $xpath = $this->build([
            new PaymentMeans(
                code: '48',
                text: 'Kreditkarte',
                dueDate: new DateTimeImmutable('2025-05-01'),
                paymentId: 'R-1',
                cardAccount: new CardAccount('1234', 'VISA', 'Erika Mustermann'),
                payeeFinancialAccount: new FinancialAccount('DE02120300000000202051'),
                paymentMandate: new PaymentMandate('M-1', 'DE02500105170137075030'),
            ),
        ]);

        $this->assertSame(
            ['cbc:PaymentMeansCode', 'cbc:PaymentDueDate', 'cbc:PaymentID', 'cac:CardAccount',
             'cac:PayeeFinancialAccount', 'cac:PaymentMandate'],
            $this->childNames($xpath, '/ubl:Invoice/cac:PaymentMeans')
        );
        $this->assertSame('Kreditkarte', $xpath->evaluate('string(/ubl:Invoice/cac:PaymentMeans/cbc:PaymentMeansCode/@name)'));
        $this->assertSame('2025-05-01', $xpath->evaluate('string(/ubl:Invoice/cac:PaymentMeans/cbc:PaymentDueDate)'));
        $this->assertSame(
            ['cbc:PrimaryAccountNumberID', 'cbc:NetworkID', 'cbc:HolderName'],
            $this->childNames($xpath, '/ubl:Invoice/cac:PaymentMeans/cac:CardAccount')
        );
        $this->assertSame(
            ['cbc:ID'],
            $this->childNames($xpath, '/ubl:Invoice/cac:PaymentMeans/cac:PayeeFinancialAccount')
        );
        $this->assertSame(
            ['cbc:ID', 'cac:PayerFinancialAccount'],
            $this->childNames($xpath, '/ubl:Invoice/cac:PaymentMeans/cac:PaymentMandate')
        );
        $this->assertSame(
            'DE02500105170137075030',
            $xpath->evaluate('string(/ubl:Invoice/cac:PaymentMeans/cac:PaymentMandate/cac:PayerFinancialAccount/cbc:ID)')
        );
    }

    #[Test]
    public function writesDirectDebit() : void
    {
        $xpath = $this->build([new PaymentMeans(code: '59', paymentMandate: new PaymentMandate('M-1', 'DE02500105170137075030'))]);

        $this->assertSame(
            ['cbc:PaymentMeansCode', 'cac:PaymentMandate'],
            $this->childNames($xpath, '/ubl:Invoice/cac:PaymentMeans')
        );
        $this->assertSame('M-1', $xpath->evaluate('string(/ubl:Invoice/cac:PaymentMeans/cac:PaymentMandate/cbc:ID)'));
    }

    #[Test]
    public function writesPaymentTermsWithSkontoLines() : void
    {
        $note = PaymentTerms::skonto(7, '2.00') . PaymentTerms::skonto(14, '1.00', '100.00');
        $this->assertSame("#SKONTO#TAGE=7#PROZENT=2.00#\n#SKONTO#TAGE=14#PROZENT=1.00#BASISBETRAG=100.00#\n", $note);

        $xpath = $this->build([new PaymentTerms($note)]);

        $this->assertSame(['cbc:Note'], $this->childNames($xpath, '/ubl:Invoice/cac:PaymentTerms'));
        $this->assertSame($note, $xpath->evaluate('string(/ubl:Invoice/cac:PaymentTerms/cbc:Note)'));
    }

    /**
     * @return iterable<string, array{int, string|int|float, string|int|float|null, string}>
     */
    public static function skontoLines() : iterable
    {
        yield 'two decimal string' => [7, '2.00', null, "#SKONTO#TAGE=7#PROZENT=2.00#\n"];
        yield 'integer string' => [7, '2', null, "#SKONTO#TAGE=7#PROZENT=2.00#\n"];
        yield 'one decimal string' => [10, '2.5', null, "#SKONTO#TAGE=10#PROZENT=2.50#\n"];
        yield 'int' => [14, 3, null, "#SKONTO#TAGE=14#PROZENT=3.00#\n"];
        yield 'float' => [14, 1.5, null, "#SKONTO#TAGE=14#PROZENT=1.50#\n"];
        yield 'zero days' => [0, '0', null, "#SKONTO#TAGE=0#PROZENT=0.00#\n"];
        yield 'base amount string' => [14, '1', '100', "#SKONTO#TAGE=14#PROZENT=1.00#BASISBETRAG=100.00#\n"];
        yield 'base amount int' => [14, '1.00', 250, "#SKONTO#TAGE=14#PROZENT=1.00#BASISBETRAG=250.00#\n"];
        yield 'base amount float' => [14, '1.00', 99.9, "#SKONTO#TAGE=14#PROZENT=1.00#BASISBETRAG=99.90#\n"];
        yield 'negative base amount' => [14, '1.00', '-50.5', "#SKONTO#TAGE=14#PROZENT=1.00#BASISBETRAG=-50.50#\n"];
        yield 'long integer string' => [7, '2', '12345678901234567890', "#SKONTO#TAGE=7#PROZENT=2.00#BASISBETRAG=12345678901234567890.00#\n"];
    }

    #[Test]
    #[DataProvider('skontoLines')]
    public function writesSkontoLinesInTheBrDe18Format(
        int $days,
        string | int | float $percent,
        string | int | float | null $baseAmount,
        string $expected,
    ) : void {
        $line = PaymentTerms::skonto($days, $percent, $baseAmount);

        $this->assertSame($expected, $line);
        $this->assertMatchesRegularExpression(
            '/^#SKONTO#TAGE=[0-9]+#PROZENT=[0-9]+\.[0-9]{2}(#BASISBETRAG=-?[0-9]+\.[0-9]{2})?#$/',
            substr($line, 0, -1)
        );
    }

    /**
     * @return iterable<string, array{int, string|int|float, string|int|float|null, string}>
     */
    public static function invalidSkontoArguments() : iterable
    {
        yield 'negative days' => [-1, '2.00', null, '$days'];
        yield 'negative percent string' => [7, '-2.00', null, '$percent'];
        yield 'negative percent int' => [7, -2, null, '$percent'];
        yield 'negative percent float' => [7, -0.5, null, '$percent'];
        yield 'percent with comma' => [7, '2,00', null, '$percent'];
        yield 'percent with sign' => [7, '+2.00', null, '$percent'];
        yield 'percent with whitespace' => [7, ' 2.00', null, '$percent'];
        yield 'percent with trailing dot' => [7, '2.', null, '$percent'];
        yield 'percent in exponent notation' => [7, '2e1', null, '$percent'];
        yield 'percent with injected segment' => [7, '2.00#BASISBETRAG=1.00', null, '$percent'];
        yield 'empty percent' => [7, '', null, '$percent'];
        yield 'base amount with comma' => [7, '2.00', '100,00', '$baseAmount'];
        yield 'base amount with currency' => [7, '2.00', '100.00 EUR', '$baseAmount'];
        yield 'percent string with three decimals' => [7, '2.005', null, '$percent'];
        yield 'percent float with three decimals' => [7, 2.005, null, '$percent'];
        yield 'base amount with three decimals' => [7, '2.00', '100.001', '$baseAmount'];
    }

    #[Test]
    #[DataProvider('invalidSkontoArguments')]
    public function rejectsInvalidSkontoArguments(
        int $days,
        string | int | float $percent,
        string | int | float | null $baseAmount,
        string $parameter,
    ) : void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($parameter);

        PaymentTerms::skonto($days, $percent, $baseAmount);
    }

    #[Test]
    public function rejectsNonFiniteSkontoNumbers() : void
    {
        // Not in the data provider: PHPUnit cannot export INF and NAN without warnings.
        foreach ([[INF, null, '$percent'], [NAN, null, '$percent'], ['2.00', -INF, '$baseAmount']] as [$percent, $base, $parameter]) {
            try {
                PaymentTerms::skonto(7, $percent, $base);
                $this->fail('No exception for a non-finite ' . $parameter . '.');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString($parameter, $exception->getMessage());
            }
        }
    }

    #[Test]
    public function writesLegalMonetaryTotalInSchemaOrder() : void
    {
        $xpath = $this->build([
            new LegalMonetaryTotal(
                lineExtensionAmount: new Amount('100.00', 'EUR'),
                taxExclusiveAmount: new Amount('110.00', 'EUR'),
                taxInclusiveAmount: new Amount('130.90', 'EUR'),
                allowanceTotalAmount: new Amount('5.00', 'EUR'),
                chargeTotalAmount: new Amount('15.00', 'EUR'),
                prepaidAmount: new Amount('30.00', 'EUR'),
                payableRoundingAmount: new Amount('0.10', 'EUR'),
                payableAmount: new Amount('101.00', 'EUR'),
            ),
        ]);

        $this->assertSame(
            ['cbc:LineExtensionAmount', 'cbc:TaxExclusiveAmount', 'cbc:TaxInclusiveAmount', 'cbc:AllowanceTotalAmount',
             'cbc:ChargeTotalAmount', 'cbc:PrepaidAmount', 'cbc:PayableRoundingAmount', 'cbc:PayableAmount'],
            $this->childNames($xpath, '/ubl:Invoice/cac:LegalMonetaryTotal')
        );
        $this->assertSame('101.00', $xpath->evaluate('string(/ubl:Invoice/cac:LegalMonetaryTotal/cbc:PayableAmount)'));
        $this->assertSame('EUR', $xpath->evaluate('string(/ubl:Invoice/cac:LegalMonetaryTotal/cbc:PayableAmount/@currencyID)'));
    }

    #[Test]
    public function writesMinimalLegalMonetaryTotal() : void
    {
        $xpath = $this->build([
            new LegalMonetaryTotal(
                lineExtensionAmount: new Amount('450.00', 'EUR'),
                taxExclusiveAmount: new Amount('450.00', 'EUR'),
                taxInclusiveAmount: new Amount('450.00', 'EUR'),
                payableAmount: new Amount('450.00', 'EUR'),
            ),
        ]);

        $this->assertSame(
            ['cbc:LineExtensionAmount', 'cbc:TaxExclusiveAmount', 'cbc:TaxInclusiveAmount', 'cbc:PayableAmount'],
            $this->childNames($xpath, '/ubl:Invoice/cac:LegalMonetaryTotal')
        );
    }

}
