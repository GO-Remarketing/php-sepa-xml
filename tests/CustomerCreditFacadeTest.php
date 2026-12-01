<?php

namespace Tests;

use Digitick\Sepa\TransferFile\Factory\TransferFileFacadeFactory;

/**
 * Class CustomerCreditFacadeTest
 */
class CustomerCreditFacadeTest extends \PHPUnit\Framework\TestCase
{

    /**
     * Test creation of file via Factory and Facade
     *
     * @param string $schema
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('schemaProvider')]
    public function testValidFileCreationWithFacade($schema)
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');

        $credit = TransferFileFacadeFactory::createCustomerCredit('test123', 'Me', $schema);
        $paymentInformation = $credit->addPaymentInfo(
            'firstPayment',
            array(
                'id' => 'firstPayment',
                'debtorName' => 'My Company',
                'debtorAccountIBAN' => 'FI1350001540000056',
                'debtorAgentBIC' => 'PSSTFRPPMON'
            )
        );
        $paymentInformation->setBatchBooking(true);

        $credit->addTransfer(
            'firstPayment',
            array(
                'amount' => '500',
                'creditorIban' => 'FI1350001540000056',
                'creditorBic' => 'OKOYFIHH',
                'creditorName' => 'Their Company',
                'remittanceInformation' => 'Purpose of this credit'
            )
        );

        $dom->loadXML($credit->asXML());
        $this->assertTrue($dom->schemaValidate(__DIR__ . "/" . $schema . ".xsd"));
    }

    /**
     * Test creation of file via Factory and Facade
     *
     * @param string $schema
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('schemaProviderEmptyBic')]
    public function testValidFileCreationWithFacadeWithoutDebtorBic($schema)
    {

        $dom = new \DOMDocument('1.0', 'UTF-8');

        $credit = TransferFileFacadeFactory::createCustomerCredit('test123', 'Me', $schema);
        $paymentInformation = $credit->addPaymentInfo(
            'firstPayment',
            array(
                'id' => 'firstPayment',
                'debtorName' => 'My Company',
                'debtorAccountIBAN' => 'FI1350001540000056'
            )
        );
        $paymentInformation->setBatchBooking(true);

        $credit->addTransfer(
            'firstPayment',
            array(
                'amount' => '500',
                'creditorIban' => 'FI1350001540000056',
                'creditorName' => 'Their Company',
                'remittanceInformation' => 'Purpose of this credit'
            )
        );

        $dom->loadXML($credit->asXML());
        $this->assertTrue($dom->schemaValidate(__DIR__ . "/" . $schema . ".xsd"));
    }

    /**
     * @return array
     */
    public static function schemaProvider()
    {
        return array(
            array("pain.001.001.03"),
            array("pain.001.002.03"),
            array("pain.001.003.03")
        );
    }

    /**
     * @return array
     */
    public static function schemaProviderEmptyBic()
    {
        return array(
            array("pain.001.001.03"),
            array("pain.001.003.03")
        );
    }
}