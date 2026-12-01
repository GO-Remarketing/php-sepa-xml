<?php

namespace tests;

use Digitick\Sepa\DomBuilder\CustomerCreditTransferDomBuilder;
use Digitick\Sepa\DomBuilder\CustomerDirectDebitTransferDomBuilder;
use Digitick\Sepa\GroupHeader;
use Digitick\Sepa\PaymentInformation;
use Digitick\Sepa\TransferFile\CustomerCreditTransferFile;
use Digitick\Sepa\TransferFile\CustomerDirectDebitTransferFile;
use Digitick\Sepa\TransferInformation\CustomerCreditTransferInformation;
use Digitick\Sepa\TransferInformation\CustomerDirectDebitTransferInformation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Php86CompatibilityTest extends TestCase
{
    #[DataProvider('referenceCases')]
    public function testOptionalReferencesPreserveRemittanceAndAmounts($type, $reference)
    {
        $document = $this->createDocument($type, $reference, 'Invoice 123');
        $xpath = new \DOMXPath($document);
        $structured = $reference !== null && $reference !== '';

        $this->assertSame($structured ? 1 : 0, $xpath->query('//*[local-name()="Strd"]')->length);
        $this->assertSame($structured ? 0 : 1, $xpath->query('//*[local-name()="Ustrd"]')->length);
        $this->assertSame(
            $structured ? $reference : 'Invoice 123',
            $xpath->evaluate('string(//*[local-name()="RmtInf"]//*[local-name()="Ref" or local-name()="Ustrd"])')
        );
        $this->assertSame('49.95', $xpath->evaluate('string(//*[local-name()="InstdAmt"])'));
        $this->assertSame('49.95', $xpath->evaluate('string(//*[local-name()="GrpHdr"]/*[local-name()="CtrlSum"])'));
    }

    public static function referenceCases()
    {
        foreach (array('credit', 'debit') as $type) {
            foreach (array(null, '', '0', 'RF81123453') as $reference) {
                yield array($type, $reference);
            }
        }
    }

    public function testCreditTransferCanOmitReferenceAndRemittance()
    {
        $document = $this->createDocument('credit', null, null);
        $xpath = new \DOMXPath($document);
        $this->assertSame(0, $xpath->query('//*[local-name()="RmtInf"]')->length);
    }

    #[DataProvider('amountCases')]
    public function testAmountConversionPreservesIntegerCents($amount, $cents)
    {
        $transfer = new CustomerDirectDebitTransferInformation($amount, 'FI1350001540000056', 'Their Corp');
        $this->assertSame($cents, $transfer->getTransferAmount());
    }

    public static function amountCases()
    {
        return array(array(49.95, 4995), array('19.999', 1999), array(4995, 4995));
    }

    private function createDocument($type, $reference, $remittance)
    {
        $header = new GroupHeader('php86-regression', 'My Corp');
        $payment = new PaymentInformation('payment', 'FR1420041010050500013M02606', 'PSSTFRPPMON', 'My Corp');
        $payment->setDueDate(new \DateTime('2026-12-01'));
        if ($type === 'debit') {
            $schema = 'pain.008.001.02';
            $file = new CustomerDirectDebitTransferFile($header);
            $builder = new CustomerDirectDebitTransferDomBuilder($schema);
            $transfer = new CustomerDirectDebitTransferInformation(49.95, 'FI1350001540000056', 'Their Corp');
            $transfer->setMandateId('mandate-123');
            $transfer->setMandateSignDate(new \DateTime('2026-01-01'));
            $payment->setSequenceType(PaymentInformation::S_ONEOFF);
            $payment->setCreditorId('DE21WVM1234567890');
        } else {
            $schema = 'pain.001.001.03';
            $file = new CustomerCreditTransferFile($header);
            $builder = new CustomerCreditTransferDomBuilder($schema);
            $transfer = new CustomerCreditTransferInformation(49.95, 'FI1350001540000056', 'Their Corp');
        }
        $transfer->setBic('OKOYFIHH');
        if ($reference !== null) {
            $transfer->setCreditorReference($reference);
        }
        if ($remittance !== null) {
            $transfer->setRemittanceInformation($remittance);
        }
        $payment->addTransfer($transfer);
        $file->addPaymentInformation($payment);
        $file->accept($builder);
        $document = new \DOMDocument();
        $document->loadXML($builder->asXml());
        $this->assertTrue($document->schemaValidate(__DIR__ . '/' . $schema . '.xsd'));

        return $document;
    }
}
