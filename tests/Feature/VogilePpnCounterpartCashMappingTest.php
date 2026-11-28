<?php

namespace Tests\Feature;

use Tests\TestCase;

class VogilePpnCounterpartCashMappingTest extends TestCase
{
    public function test_ppn_input_and_output_are_always_paired_with_cash(): void
    {
        $this->assertSame('Kas', config('vogile_journal.accounts.cash'));
        $this->assertSame('PPN Masukan', config('vogile_journal.accounts.ppn_input'));
        $this->assertSame('PPN Keluaran', config('vogile_journal.accounts.ppn_output'));

        // Pembelian: PPN Masukan didebit dan Kas dikredit, baik tunai maupun kredit.
        foreach (['cash', 'credit'] as $condition) {
            $mapping = config("vogile_journal.mappings.purchase.{$condition}");
            $this->assertSame('ppn_input', $mapping['tax_debit']);
            $this->assertSame('cash', $mapping['tax_credit']);
        }

        // Penjualan: Kas didebit dan PPN Keluaran dikredit, baik tunai maupun kredit.
        foreach (['cash', 'credit'] as $condition) {
            $mapping = config("vogile_journal.mappings.sale.{$condition}");
            $this->assertSame('cash', $mapping['tax_debit']);
            $this->assertSame('ppn_output', $mapping['tax_credit']);
        }

        // Retur pembelian membalik pasangan PPN Masukan melalui Kas.
        foreach (['cash', 'credit'] as $condition) {
            $mapping = config("vogile_journal.mappings.purchase_return.{$condition}");
            $this->assertSame('cash', $mapping['tax_debit']);
            $this->assertSame('ppn_input', $mapping['tax_credit']);
        }

        // Retur penjualan membalik pasangan PPN Keluaran melalui Kas.
        foreach (['cash', 'credit'] as $condition) {
            $mapping = config("vogile_journal.mappings.sale_return.{$condition}");
            $this->assertSame('ppn_output', $mapping['tax_debit']);
            $this->assertSame('cash', $mapping['tax_credit']);
        }
    }

    public function test_dpp_counterparts_for_credit_transactions_remain_receivable_or_payable(): void
    {
        $purchase = config('vogile_journal.mappings.purchase.credit');
        $sale = config('vogile_journal.mappings.sale.credit');
        $purchaseReturn = config('vogile_journal.mappings.purchase_return.credit');
        $saleReturn = config('vogile_journal.mappings.sale_return.credit');

        $this->assertSame('accounts_payable', $purchase['credit']);
        $this->assertSame('accounts_receivable', $sale['debit']);
        $this->assertSame('accounts_payable', $purchaseReturn['debit']);
        $this->assertSame('accounts_receivable', $saleReturn['credit']);
    }
}
