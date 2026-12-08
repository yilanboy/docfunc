<?php

use App\Models\Passkey;
use App\Models\User;

test('user settings pages render cleanly across desktop and mobile with shared tabs styling', function () {
    $user = User::factory()->create([
        'name' => 'allen_settings',
        'email' => 'allen@example.com',
        'introduction' => '簡潔、克制的開發者個人介紹。',
    ]);

    Passkey::factory()->create([
        'owner_id' => $user->id,
        'name' => 'MacBook Pro Touch ID',
        'data' => [
            'publicKeyCredentialId' => 'test-credential-id',
            'credentialPublicKey' => 'test-public-key',
            'transports' => ['internal', 'hybrid'],
        ],
    ]);

    loginAsUser($user);

    $activeTabText = "document.querySelector('nav[aria-label=\"會員設定\"] a[aria-current=\"page\"]')?.textContent.trim()";

    $page = $this->visit(route('settings.users.edit', ['id' => $user->id]))->resize(1280, 800);

    $page->assertNoJavaScriptErrors()->assertSee('編輯個人資料')->assertSee('allen_settings');

    expect($page->script($activeTabText))->toBe('個人資料');

    // Trigger a Livewire update request and verify active tab stays highlighted
    $page->click('儲存變更')->assertSee('個人資料更新成功')->assertNoJavaScriptErrors();
    expect($page->script($activeTabText))->toBe('個人資料');

    $page->script(
        "document.documentElement.setAttribute('data-theme', 'dark'); localStorage.setItem('theme', 'dark');",
    );

    // Navigate via top segmented bar to password edit
    $page->click('修改密碼')->assertSee('修改密碼')->assertNoJavaScriptErrors();
    expect($page->script($activeTabText))->toBe('修改密碼');

    // Navigate to passkeys edit
    $page->click('密碼金鑰')->assertSee('MacBook Pro Touch ID')->assertNoJavaScriptErrors();
    expect($page->script($activeTabText))->toBe('密碼金鑰');

    // Navigate to destroy account
    $page->click('刪除帳號')->assertSee('寄出刪除帳號信件')->assertNoJavaScriptErrors();
    expect($page->script($activeTabText))->toBe('刪除帳號');

    // Mobile check on edit page
    $page->resize(390, 844)->click('個人資料')->assertSee('編輯個人資料');

    $mobileOverflow = $page->script('document.documentElement.scrollWidth > document.documentElement.clientWidth');
    expect($mobileOverflow)->toBeFalse();
    expect($page->script($activeTabText))->toBe('個人資料');
});
