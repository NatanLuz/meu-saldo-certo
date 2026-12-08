<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class PasswordRecoveryFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_recovered_from_the_rendered_email(): void
    {
        config(['mail.default' => 'array']);
        $account = User::factory()->create(['email' => 'finance@example.test']);
        $oldPassword = 'password'; // Default password from UserFactory.
        $newPassword = 'local-test-new-password';

        $this->get(route('password.request'))->assertOk();
        $this->fromRoute('password.request')
            ->post(route('password.email'), ['email' => $account->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasNoErrors();

        $transport = Mail::mailer('array')->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $this->assertCount(1, $transport->messages());
        $message = $transport->messages()->sole()->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $message);
        $this->assertSame($account->email, $message->getTo()[0]->getAddress());

        $html = $message->getHtmlBody();
        $this->assertNotNull($html);
        $this->assertSame(1, preg_match('~href="([^"]+/reset-password/[^"]+)"~', $html, $matches));
        $link = html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8');
        $page = $this->get($link)->assertOk();
        $this->assertSame(1, preg_match('~name="token" value="([^"]+)"~', $page->getContent(), $token));
        $page->assertSee('value="'.$account->email.'"', false);

        $this->from($link)->post(route('password.store'), [
            'token' => $token[1],
            'email' => $account->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('login'))->assertSessionHasNoErrors();

        $this->fromRoute('login')->post(route('login'), [
            'email' => $account->email,
            'password' => $oldPassword,
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), ['email' => $account->email, 'password' => $newPassword])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($account);
        $this->get(route('dashboard'))->assertOk();
    }
}
