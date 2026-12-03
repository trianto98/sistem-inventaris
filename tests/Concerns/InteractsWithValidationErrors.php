<?php

namespace Tests\Concerns;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

trait InteractsWithValidationErrors
{
    protected function withValidationErrors(
        array $messages,
        array $oldInput = [],
    ): static {
        $this->assertSame(
            'json',
            config('session.serialization')
        );

        $errors = new ViewErrorBag;

        $errors->put(
            'default',
            new MessageBag($messages)
        );

        $this->withSession([
            'errors' => $errors,
            '_old_input' => $oldInput,
        ]);

        $session = $this->app['session.store'];

        // Simpan melalui mekanisme serialisasi session Laravel.
        $session->save();

        // Gunakan session yang sama pada HTTP request berikutnya.
        $this->withCookie(
            $session->getName(),
            $session->getId()
        );

        return $this;
    }
}
