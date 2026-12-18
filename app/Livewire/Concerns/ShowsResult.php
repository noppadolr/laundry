<?php

namespace App\Livewire\Concerns;

use App\Exceptions\BusinessRuleException;

/**
 * Shows the outcome of an action in the <x-result-modal /> of the page.
 */
trait ShowsResult
{
    public bool $showResult = false;

    public bool $resultIsSuccess = true;

    public string $resultTitle = '';

    public string $resultMessage = '';

    protected function showSuccess(string $title, string $message = ''): void
    {
        $this->fillResult(true, $title, $message);
    }

    protected function showFailure(string $title, string $message = ''): void
    {
        $this->fillResult(false, $title, $message);
    }

    /**
     * Run an action and show the message of a business rule that refuses it.
     *
     * @param  callable(): mixed  $action
     */
    protected function attempt(callable $action): bool
    {
        try {
            $action();

            return true;
        } catch (BusinessRuleException $exception) {
            $this->showFailure('ทำรายการไม่ได้', $exception->getMessage());

            return false;
        }
    }

    private function fillResult(bool $isSuccess, string $title, string $message): void
    {
        $this->resultIsSuccess = $isSuccess;
        $this->resultTitle = $title;
        $this->resultMessage = $message;
        $this->showResult = true;
    }
}
