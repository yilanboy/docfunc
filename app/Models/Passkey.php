<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PasskeyFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Passkey extends Model
{
    /** @use HasFactory<PasskeyFactory> */
    use HasFactory;

    // shortcut: static map of common AAGUIDs; switch to cached FIDO MDS3 if broader coverage is needed.
    /** @var array<string, string> */
    private const array AAGUID_NAMES = [
        'fbfc3007-154e-4ecc-8c0b-6e020557d7bd' => 'Apple Passwords',
        'dd4ec289-e01d-41c9-bb89-70fa845d4bf2' => 'iCloud Keychain (Managed)',
        'ea9b8d66-4d01-1d21-3ce4-b6b48cb575d4' => 'Google Password Manager',
        'adce0002-35bc-c60a-648b-0b25f1f05503' => 'Chrome on Mac',
        '08987058-cadc-4b81-b6e1-30de50dcbe96' => 'Windows Hello',
        '9ddd1817-af5a-4672-a2b9-3e3dd95000a9' => 'Windows Hello',
        '6028b017-b1d4-4c02-b4b3-afcdafc96bb2' => 'Windows Hello',
        '53414d53-554e-4700-0000-000000000000' => 'Samsung Pass',
        'bada5566-a7aa-401f-bd96-45619a55120d' => '1Password',
        'd548826e-79b4-db40-a3d8-11116f7e8349' => 'Bitwarden',
        '531126d6-e717-415c-9320-3d9aa6981239' => 'Dashlane',
        '50726f74-6f6e-5061-7373-50726f746f6e' => 'Proton Pass',
        'fdb141b2-5d84-443e-8a35-4698c205a502' => 'KeePassXC',
        'b78a0a55-6ef8-d246-a042-ba0f6d55050c' => 'LastPass',
        'f3809540-7f14-49c1-a8b3-8f813b225541' => 'Enpass',
        'b84e4048-15dc-4dd0-8640-f4f60813c8af' => 'NordPass',
        'cb69481e-8ff7-4039-93ec-0a2729a154a8' => 'YubiKey 5 Series',
        'ee882879-721c-4913-9775-3dfcce97072a' => 'YubiKey 5 Series',
        '2fc0579f-8113-47ea-b116-bb5a8db9202a' => 'YubiKey 5 NFC',
        'c1f9a0bc-1dd2-404a-b27f-8e29047a43fd' => 'YubiKey 5 NFC FIPS',
    ];

    protected $fillable = [
        'name',
        'credential_id',
        'data',
        'last_used_at',
    ];

    protected $casts = [
        'data'         => 'json',
        'last_used_at' => 'datetime',
    ];

    /**
     * @return MorphTo<Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function authenticatorName(): Attribute
    {
        return new Attribute(
            get: function (): ?string {
                $aaguid = $this->data['aaguid'] ?? null;

                if (! is_string($aaguid)) {
                    return null;
                }

                return self::AAGUID_NAMES[strtolower($aaguid)] ?? null;
            },
        );
    }
}
