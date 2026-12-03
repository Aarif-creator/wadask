<?php

namespace Tests\Feature;

use App\Models\Contact;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * An import once wrote the CSV's country_code into custom_attributes and left
 * the real column null. Nothing downstream reads the attribute — the contacts
 * list, the CSV export and the campaign recipient builder all compose the number
 * as `country_code . mobile` — so 1,046 contacts rendered AND SENT as bare
 * national numbers (6387118205 instead of 916387118205).
 *
 * The saving hook promotes a stray attribute into the real column, which covers
 * every write path at once instead of patching each importer.
 */
class ContactCountryCodeRescueTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['contacts', 'workspaces', 'notifications'] as $t) { Schema::dropIfExists($t); }

        Schema::create('workspaces', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->text('notification_prefs')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        // Contact uses LogsNotifications, which writes a row on create().
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('workspace_id')->nullable();
            $t->text('notification_title')->nullable();
            $t->text('notification_msg')->nullable();
            $t->string('category')->nullable();
            $t->string('severity')->nullable();
            $t->string('icon')->nullable();
            $t->string('source_type')->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->string('verb')->nullable();
            $t->text('action_url')->nullable();
            $t->boolean('is_urgent')->default(0);
            $t->boolean('status')->default(1);
            $t->timestamps();
        });
        Schema::create('contacts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('workspace_id')->nullable();
            $t->text('name')->nullable();
            $t->text('display_name')->nullable();
            $t->text('mobile')->nullable();
            $t->string('mobile_hash')->nullable()->index();
            $t->string('country_code', 10)->nullable();
            $t->text('email')->nullable();
            $t->text('contact_group')->nullable();
            $t->text('custom_attributes')->nullable();
            $t->boolean('is_unsubscribed')->default(false);
            $t->timestamps();
        });
    }

    public function test_country_code_in_attributes_is_promoted_to_the_real_column(): void
    {
        $c = Contact::create([
            'workspace_id'      => 1,
            'name'              => 'Mohit Kumar',
            'mobile'            => '6387118205',
            'custom_attributes' => ['country_code' => '91'],
        ]);

        $this->assertSame('+91', $c->fresh()->country_code);
    }

    public function test_the_stale_attribute_is_removed_so_the_chip_disappears(): void
    {
        $c = Contact::create([
            'workspace_id'      => 1,
            'name'              => 'Mohit Kumar',
            'mobile'            => '6387118205',
            'custom_attributes' => ['country_code' => '91', 'role' => 'agent'],
        ]);

        $attrs = $c->fresh()->custom_attributes;
        $this->assertArrayNotHasKey('country_code', $attrs);
        $this->assertSame('agent', $attrs['role']);   // other attributes survive
    }

    public function test_mobile_hash_is_computed_from_the_rescued_country_code(): void
    {
        // Hook order matters: the rescue must run BEFORE the hash hook, or the
        // hash is built from the empty country code and inbound auto-capture
        // stops matching this contact — creating a duplicate for the same person.
        $c = Contact::create([
            'workspace_id'      => 1,
            'name'              => 'Mohit Kumar',
            'mobile'            => '6387118205',
            'custom_attributes' => ['country_code' => '91'],
        ]);

        $this->assertSame(
            Contact::hashPhone('+91', '6387118205'),
            $c->fresh()->mobile_hash
        );
    }

    public function test_an_existing_country_code_is_never_overwritten(): void
    {
        $c = Contact::create([
            'workspace_id'      => 1,
            'name'              => 'Runjun Ahmed',
            'mobile'            => '+91 6003492966',
            'country_code'      => '+91',
            'custom_attributes' => ['country_code' => '44'],   // bogus attribute
        ]);

        $this->assertSame('+91', $c->fresh()->country_code);
    }

    /**
     * Smoke test against the CLIENT'S REAL CSV (name,last_name,country_code,
     * mobile,email,group,language — country_code 91, mobile national).
     *
     * Roughly one Indian mobile in ten starts with "91", and the contacts list
     * prepends the dial code only when the number does not already start with
     * it. Those rows therefore rendered and SENT as +9124545265 — the +91
     * silently dropped. Normalising on write makes every row unambiguous.
     *
     * @dataProvider clientCsvRows
     */
    public function test_client_csv_rows_import_as_full_international_numbers(string $mobile, string $name): void
    {
        $c = Contact::create([
            "workspace_id" => 1,
            "name"         => $name,
            "mobile"       => $mobile,
            "country_code" => "91",
        ])->fresh();

        // Exactly what resources/views/user/contacts/index.blade.php renders.
        $cc    = preg_replace("/\D+/", "", (string) $c->country_code);
        $num   = preg_replace("/\D+/", "", (string) $c->mobile);
        $shown = "+" . (($cc !== "" && ! str_starts_with($num, $cc)) ? $cc . $num : $num);

        $this->assertStringStartsWith("+91", $shown, "{$name}: lost its country code");
        $this->assertSame("+91" . $mobile, $shown, "{$name}: rendered wrongly");
    }

    public static function clientCsvRows(): array
    {
        return [
            // 9145808988 — a REAL number where "91" is simply the first two
            // digits, not a dial code. Deciding by LENGTH (10 digits = national)
            // rather than by prefix is what makes this come out right.
            "91 is part of the number"          => ["9145808988", "Owner test number"],
            "starts with 91 (the broken case)"  => ["9124545265", "Srikanta Sahu"],
            "starts with 91 (2)"                => ["9117843421", "Bablu Yadav Syber"],
            "starts with 91 (3)"                => ["9102516109", "ROHIT SOREN"],
            "ordinary 10-digit"                 => ["7909593925", "Sunil Kushwaha"],
            "ordinary 10-digit (2)"             => ["8210069534", "Harendra Prasad Sah"],
            "starts with 92"                    => ["9219073547", "Alok Thakur"],
        ];
    }

    public function test_a_number_that_already_carries_its_country_code_is_not_double_prefixed(): void
    {
        $c = Contact::create([
            "workspace_id" => 1,
            "name"         => "Already international",
            "mobile"       => "919124545265",   // 12 digits
            "country_code" => "91",
        ])->fresh();

        $this->assertSame("919124545265", $c->mobile);
    }
    /**
     * The rule must hold for EVERY country, not just India.
     *
     * A flat "10 digits = national" cut-off is India-shaped and breaks where the
     * national plan is longer: a Brazilian mobile in area code 55 is
     * 55987654321 — eleven digits that START with Brazil's own dial code. Neither
     * a prefix check nor a flat length check can separate "55 the area code"
     * from "55 the country code", so it stayed national-but-unprefixed.
     *
     * nationalLength() per dial code resolves it, and an already-international
     * number can never match (it is always strlen(cc) + national, i.e. longer
     * than the national maximum) so it is never double-prefixed.
     *
     * @dataProvider worldNumbers
     */
    public function test_numbers_normalise_correctly_in_every_country(string $cc, string $input, string $expected, string $label): void
    {
        $c = Contact::create([
            "workspace_id" => 1,
            "name"         => $label,
            "mobile"       => $input,
            "country_code" => $cc,
        ])->fresh();

        $ccD   = preg_replace("/\D+/", "", (string) $c->country_code);
        $num   = preg_replace("/\D+/", "", (string) $c->mobile);
        $shown = ($ccD !== "" && ! str_starts_with($num, $ccD)) ? $ccD . $num : $num;

        $this->assertSame($expected, $shown, "{$label} ({$cc}) rendered wrongly");
    }

    public static function worldNumbers(): array
    {
        return [
            // The case a flat length rule gets wrong — a real Brazilian area code.
            "Brazil area 55"        => ["55", "55987654321", "5555987654321", "Brazil area 55"],
            "Brazil normal"         => ["55", "11987654321", "5511987654321", "Brazil"],
            "Brazil already intl"   => ["55", "5511987654321", "5511987654321", "Brazil intl"],
            "Germany starts 49"     => ["49", "49112345678", "4949112345678", "Germany 49x"],
            "Germany normal"        => ["49", "15112345678", "4915112345678", "Germany"],
            "Germany already intl"  => ["49", "4915112345678", "4915112345678", "Germany intl"],
            "India 91 in number"    => ["91", "9145808988", "919145808988", "India 91x"],
            "India already intl"    => ["91", "919145808988", "919145808988", "India intl"],
            "USA"                   => ["1", "2125551234", "12125551234", "USA"],
            "USA already intl"      => ["1", "12125551234", "12125551234", "USA intl"],
            "UK"                    => ["44", "7911123456", "447911123456", "UK"],
            "South Africa"          => ["27", "821234567", "27821234567", "South Africa"],
            "UAE"                   => ["971", "501234567", "971501234567", "UAE"],
            "China"                 => ["86", "13812345678", "8613812345678", "China"],
            "Indonesia"             => ["62", "81234567890", "6281234567890", "Indonesia"],
            "Nigeria"               => ["234", "8031234567", "2348031234567", "Nigeria"],
            "Kenya"                 => ["254", "712345678", "254712345678", "Kenya"],
            "Pakistan"              => ["92", "3001234567", "923001234567", "Pakistan"],
        ];
    }
    /**
     * Display-name override.
     *
     * Before this, the WhatsApp profile name won everywhere and the saved
     * contact name was only used when Meta sent no profile name at all. An
     * operator who had the customer saved properly still saw "Raju 🔥" in the
     * inbox. display_name is the explicit "show this instead" instruction.
     */
    public function test_display_name_wins_over_the_contact_name(): void
    {
        Contact::create([
            "workspace_id" => 1,
            "name"         => "Raju",
            "display_name" => "Rajesh Kumar — Moon Telecom",
            "mobile"       => "9145808988",
            "country_code" => "91",
        ]);

        $this->assertSame(
            "Rajesh Kumar — Moon Telecom",
            Contact::nameForPhone(1, "919145808988")
        );
    }

    public function test_it_falls_back_to_the_contact_name_when_display_name_is_empty(): void
    {
        Contact::create([
            "workspace_id" => 1,
            "name"         => "Raju",
            "display_name" => null,
            "mobile"       => "9145808989",
            "country_code" => "91",
        ]);

        $this->assertSame("Raju", Contact::nameForPhone(1, "919145808989"));
    }

    public function test_clearing_display_name_restores_the_whatsapp_name(): void
    {
        $c = Contact::create([
            "workspace_id" => 1,
            "name"         => "Raju",
            "display_name" => "Temporary label",
            "mobile"       => "9145808990",
            "country_code" => "91",
        ]);

        $c->display_name = null;
        $c->save();

        $this->assertSame("Raju", Contact::nameForPhone(1, "919145808990"));
    }

    public function test_an_unknown_number_resolves_to_nothing(): void
    {
        // No contact saved -> the caller keeps whatever WhatsApp reported.
        $this->assertNull(Contact::nameForPhone(1, "910000000000"));
    }
    public function test_contacts_without_the_attribute_are_untouched(): void
    {
        $c = Contact::create([
            'workspace_id'      => 1,
            'name'              => 'Samiksha R',
            'mobile'            => '917304004045',   // inbound capture: already international
            'custom_attributes' => ['role' => 'agent'],
        ]);

        $fresh = $c->fresh();
        $this->assertNull($fresh->country_code);
        $this->assertSame(['role' => 'agent'], $fresh->custom_attributes);
    }
}
