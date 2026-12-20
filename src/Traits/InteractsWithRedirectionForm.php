<?php

namespace Shetabit\Multipay\Traits;

use Closure;
use Shetabit\Multipay\RedirectionForm;

trait InteractsWithRedirectionForm
{
    /**
     * The view of the redirection forms of this payment, or null for the default one.
     */
    protected string|null $redirectionFormViewPath = null;

    /**
     * The function that renders the redirection forms of this payment, or null for the default one.
     */
    protected Closure|null $redirectionFormViewRenderer = null;

    /**
     * Set view path of redirection form.
     */
    public function setRedirectionFormViewPath(string $path): static
    {
        $this->redirectionFormViewPath = $path;

        return $this;
    }

    /**
     * Retrieve default view path of redirection form.
     */
    public static function getRedirectionFormDefaultViewPath() : string
    {
        return RedirectionForm::getDefaultViewPath();
    }

    /**
     * Retrieve current view path of redirection form.
     */
    public function getRedirectionFormViewPath() : string
    {
        return $this->redirectionFormViewPath ?? RedirectionForm::getDefaultViewPath();
    }

    /**
     * Set view renderer
     */
    public function setRedirectionFormViewRenderer(callable $renderer): static
    {
        $this->redirectionFormViewRenderer = $renderer(...);

        return $this;
    }

    /**
     * Give the redirection form the view and the renderer of this payment.
     */
    protected function prepareRedirectionForm(RedirectionForm $form) : RedirectionForm
    {
        // a driver with a view of its own, like the local one, keeps it
        if ($this->redirectionFormViewPath !== null && $form->getViewPath() === RedirectionForm::getDefaultViewPath()) {
            $form->setViewPath($this->redirectionFormViewPath);
        }

        if ($this->redirectionFormViewRenderer !== null) {
            $form->setViewRenderer($this->redirectionFormViewRenderer);
        }

        return $form;
    }
}
