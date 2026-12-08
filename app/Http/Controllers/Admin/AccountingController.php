<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AccountingBankRecPostService;
use App\Services\AccountingInvoicePostService;
use App\Services\AccountingPostService;
use App\Services\AccountingAttachmentService;
use App\Services\AdminAccountingCompletionService;
use App\Services\AdminAccountingControlsService;
use App\Services\AdminToolsService;
use App\Services\AdminWriteService;
use Illuminate\Http\Response;

final class AccountingController extends Controller
{
    public function __construct(
        private readonly Response $response,
        private readonly AdminToolsService $access,
        private readonly AccountingPostService $accounting,
    ) {}

    public function account(): never
    {
        $this->access->adminRequire('accounting');
        $this->accounting->createAccount();
    }

    public function attachment(AccountingAttachmentService $service, string $publicId)
    {
        $this->access->adminRequire('accounting');

        return $service->download(app(\Illuminate\Database\ConnectionInterface::class), $publicId);
    }

    public function accountUpdate(): never
    {
        $this->access->adminRequire('accounting');
        $this->accounting->updateAccount();
    }

    public function bankrecAdjust(AccountingBankRecPostService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->adjust();
    }

    public function bankrecComplete(AccountingBankRecPostService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->complete();
    }

    public function bankrecCreate(AccountingBankRecPostService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->create();
    }

    public function bankrecDeleteLine(AccountingBankRecPostService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->deleteLine();
    }

    public function bankrecImport(AccountingBankRecPostService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->import();
    }

    public function bankrecLine(AccountingBankRecPostService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->saveLine();
    }

    public function bankrecMatch(AccountingBankRecPostService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->match();
    }

    public function bankrecPreview(AdminWriteService $service): Response
    {
        $service->preview();

        return $this->response;
    }

    public function bankrecReopen(AccountingBankRecPostService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->reopen();
    }

    public function bankrecUnmatch(AccountingBankRecPostService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->unmatch();
    }

    public function bankrecUpdate(AccountingBankRecPostService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->update();
    }

    public function commissionRule(\Illuminate\Http\Request $request, AccountingInvoicePostService $service): Response
    {
        $this->access->adminRequire('accounting');
        if ((string) $request->post('inline') === '1') {
            $service->commissionRuleInline();

            return $this->response;
        }
        $service->commissionRule();
    }

    public function commissionRuleInline(AccountingInvoicePostService $service): Response
    {
        $this->access->adminRequire('accounting');
        $service->commissionRuleInline();

        return $this->response;
    }

    public function completionAsset(AdminAccountingCompletionService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->createAsset();
    }

    public function completionAssetOperation(AdminAccountingCompletionService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->operateAsset();
    }

    public function completionDepreciate(AdminAccountingCompletionService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->depreciate();
    }

    public function completionEmployee(AdminAccountingCompletionService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->saveEmployee();
    }

    public function completionFxRevalue(AdminAccountingCompletionService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->revalueCurrency();
    }

    public function completionOpeningBalance(AdminAccountingCompletionService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->openingBalance();
    }

    public function completionPayroll(AdminAccountingCompletionService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->createPayroll();
    }

    public function completionPayrollPayment(AdminAccountingCompletionService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->settlePayroll();
    }

    public function controlAdjustment(AdminAccountingControlsService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->adjustment();
    }

    public function controlBankLine(AdminAccountingControlsService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->bankLine();
    }

    public function controlBankMatch(AdminAccountingControlsService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->bankMatch();
    }

    public function controlCostCenter(AdminAccountingControlsService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->costCenter();
    }

    public function controlCurrency(AdminAccountingControlsService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->currency();
    }

    public function controlPeriod(AdminAccountingControlsService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->savePeriod();
    }

    public function controlReopen(AdminAccountingControlsService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->reopenPeriod();
    }

    public function controlReverse(AdminAccountingControlsService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->reverseEntry();
    }

    public function controlSettlement(AdminAccountingControlsService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->settlement();
    }

    public function expense(): never
    {
        $this->access->adminRequire('accounting');
        $this->accounting->saveExpense();
    }

    public function invoice(AccountingInvoicePostService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->saveInvoice();
    }

    public function journal(): never
    {
        $this->access->adminRequire('accounting');
        $this->accounting->saveJournal();
    }

    public function payment(): never
    {
        $this->access->adminRequire('accounting');
        $this->accounting->savePayment();
    }

    public function receipt(): never
    {
        $this->access->adminRequire('accounting');
        $this->accounting->saveReceipt();
    }

    public function settings(AccountingInvoicePostService $service): never
    {
        $this->access->adminRequire('accounting');
        $service->settings();
    }

}
