<?php

namespace Tests\Feature;

use App\Models\RecruitmentLead;
use App\Models\Subscription;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SubscriberRecruitmentPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_subscriber_can_preview_and_share_their_own_recruitment_page(): void
    {
        $owner = $this->subscriber();

        $this->actingAs($owner)->get(route('subscriber-recruitment.index'))
            ->assertOk()
            ->assertSee('Landing Page Rekrutmen Anda')
            ->assertSee('Tampilan Landing Page Rekrutmen')
            ->assertSee('<iframe', false)
            ->assertSee(route('subscriber-recruitment.show', $owner->landing_page_slug), false)
            ->assertSee('Salin Link');
    }

    public function test_menu_and_management_page_require_an_active_subscription(): void
    {
        $nonSubscriber = User::factory()->create(['status' => 'Active']);
        $nonSubscriber->assignRole(Role::firstOrCreate(['name' => 'Health Planner']));

        $this->get(route('subscriber-recruitment.index'))->assertRedirect(route('login'));
        $this->actingAs($nonSubscriber)->get(route('subscriber-recruitment.index'))
            ->assertRedirect(route('subscriptions.index'));
        $this->actingAs($nonSubscriber)->get(route('subscriptions.index'))
            ->assertOk()->assertDontSee('Landing Page Rekrutmen');

        $this->actingAs($this->subscriber())->get(route('subscriptions.index'))
            ->assertOk()->assertSee('Landing Page Rekrutmen')
            ->assertSee(route('subscriber-recruitment.index'), false);
    }

    public function test_guest_sees_the_page_owner_and_registers_through_the_interest_form(): void
    {
        $owner = $this->subscriber();

        $this->get(route('subscriber-recruitment.show', $owner->landing_page_slug))
            ->assertOk()
            ->assertSee('Dari Kebutuhan Air Minum Sehari-hari,')
            ->assertSee('The Concept')
            ->assertSee('Rp88.000')
            ->assertSee('Nama Lengkap')
            ->assertSee('Nadia Putri')
            ->assertSee('Health Planner')
            ->assertSee('Kenali Peluang Bersama Tim Kami')
            ->assertDontSee('Tanya Nadia Putri')
            ->assertDontSee('wa.me/', false)
            ->assertSee(route('subscriber-recruitment.submit', $owner->landing_page_slug), false)
            ->assertDontSee('Gabrielle');
    }

    public function test_recruitment_page_uses_generic_drinking_water_content(): void
    {
        $owner = $this->subscriber();
        $response = $this->get(route('subscriber-recruitment.show', $owner->landing_page_slug))->assertOk();

        $this->assertStringNotContainsStringIgnoringCase('coway', $response->getContent());
        $response->assertSee('water purifier')
            ->assertSee("Let's Grow Community", false)
            ->assertSee('Budget air sudah ada.')
            ->assertSee('Hanya memindahkan anggaran rutin air minum ke pilihan solusi yang lebih praktis.');
        $response->assertSee('src="'.asset('images/recruitment/letsgrow-logo.png').'"', false)
            ->assertSee("Let's Grow Community — halaman rekrutmen Nadia Putri", false)
            ->assertSee("<span>Let's Grow<span>Community</span></span>", false);
    }

    public function test_recruitment_refresh_preserves_all_fifteen_original_sections(): void
    {
        $owner = $this->subscriber();
        $html = $this->get(route('subscriber-recruitment.show', $owner->landing_page_slug))->assertOk()->getContent();

        $this->assertSame(15, substr_count($html, '<section '));
        foreach (['pengenalan', 'tantangan', 'peluang', 'solusi', 'bukti-penghasilan', 'materi', 'cara-kerja', 'mulai-dari-dasar', 'cerita', 'pembimbing', 'dukungan', 'undangan', 'faq', 'langkah-pertama', 'form-minat'] as $section) {
            $this->assertMatchesRegularExpression('/<section id="'.preg_quote($section, '/').'"/', $html);
        }
    }

    public function test_every_section_has_an_image_without_visible_image_captions(): void
    {
        $owner = $this->subscriber();
        $html = $this->get(route('subscriber-recruitment.show', $owner->landing_page_slug))->assertOk()->getContent();

        preg_match_all('/<section id="([^"]+)"[^>]*>(.*?)<\/section>/s', $html, $sections, PREG_SET_ORDER);
        $this->assertCount(15, $sections);
        foreach ($sections as $section) {
            $this->assertStringContainsString('<img ', $section[2], 'Missing image in '.$section[1]);
        }
        $this->assertStringNotContainsString('<figcaption', $html);
        foreach (['family', 'learning', 'pour', 'solutions', 'discussion', 'steps', 'mentoring', 'stories', 'workspace', 'support', 'classroom', 'questions', 'choice', 'signup'] as $image) {
            foreach (['', '-768'] as $size) {
                $this->assertFileExists(public_path('images/recruitment/drinking-water-'.$image.$size.'.webp'));
            }
        }
    }

    public function test_income_proof_displays_redacted_screenshots_and_enlargement_links(): void
    {
        $owner = $this->subscriber();
        $response = $this->get(route('subscriber-recruitment.show', $owner->landing_page_slug))->assertOk();

        foreach (['20-juli', '20-agustus', '18-september', '19-juni', '20-mei'] as $receipt) {
            $version = in_array($receipt, ['19-juni', '20-mei'], true) ? '-redacted-v2.webp' : '-redacted.webp';
            $redacted = 'images/recruitment/commission-'.$receipt.$version;
            $response->assertSee('src="'.asset($redacted).'"', false)
                ->assertSee('href="'.asset($redacted).'"', false)
                ->assertDontSee('commission-'.$receipt.'.png', false);
            $this->assertFileExists(public_path($redacted));
            $this->assertFileDoesNotExist(public_path('images/recruitment/commission-'.$receipt.'.png'));
        }
        $response->assertSee('Masuk Rekening Langsung')->assertSee('Perusahaan yang Urus')->assertSee('10 JUTA RUMAH');
    }

    public function test_full_draft_wording_and_classroom_invitation_are_rendered(): void
    {
        $owner = $this->subscriber();
        $response = $this->get(route('subscriber-recruitment.show', $owner->landing_page_slug))->assertOk();

        $response->assertSee('Air minum adalah kebutuhan pokok setiap keluarga seumur hidup.')
            ->assertSee('Punya penghasilan rutin bukan jaminan keuangan aman ketika inflasi dan biaya kebutuhan rumah tangga terus bertambah setiap bulan.')
            ->assertSee('Setiap bulan, rata-rata keluarga di Indonesia mengeluarkan uang Rp200rb–400rb khusus untuk satu hal:')
            ->assertSee('Mengapa Industri Solusi Pemurnian Air Memiliki Pasar Raksasa?')
            ->assertSee('Kami akan buka-bukaan semuanya — dari anatomi market, blueprint konsep, sampai cara menghasilkan uang secara nyata.')
            ->assertSee('keuntungan 500-1.000% dari omset')
            ->assertSee('4 Langkah Sederhana Memulai dan Memahami Peluang Bisnis Ini')
            ->assertSee('Belum Berpengalaman Jualan? Mulai dengan Memahami Dasarnya.')
            ->assertSee('dalam kurun waktu sekitar enam bulan berhasil membalikkan kondisi finansial dan mencatatkan penghasilan rutin dua digit.')
            ->assertSee('Belajar Langsung dari Praktisi yang Menguasai Lapangan')
            ->assertSee('Anda Tidak Melangkah Sendirian: Ekosistem Pendampingan Penuh')
            ->assertSee('Produk apa yang sebenarnya ditawarkan?')
            ->assertSee('Tutup Halaman Ini')
            ->assertSee('AMBIIL PELUANG INI')
            ->assertSee('AMBIL PELUANG NYA')
            ->assertSee('Ambil Langkah Pertama untuk Mengenal Peluang Ini , Investasi Ilmu dan Pelajari Peluang nya Rp88.000')
            ->assertSee('src="'.asset('images/recruitment/drinking-water-classroom.webp').'"', false)
            ->assertDontSee('drinking-water-invitation.webp');
    }

    public function test_logged_in_visitor_does_not_replace_the_owner_of_a_shared_page(): void
    {
        $owner = $this->subscriber();
        $visitor = $this->subscriber(['name' => 'Visitor', 'full_name' => 'Other Subscriber', 'phone_number' => '089876543210']);

        $this->actingAs($visitor)->get(route('subscriber-recruitment.index'))
            ->assertSee(route('subscriber-recruitment.show', $visitor->landing_page_slug), false)
            ->assertDontSee(route('subscriber-recruitment.show', $owner->landing_page_slug), false);

        $this->actingAs($visitor)->get(route('subscriber-recruitment.show', $owner->landing_page_slug))
            ->assertOk()->assertSee('Nadia Putri')
            ->assertSee(route('subscriber-recruitment.submit', $owner->landing_page_slug), false)
            ->assertDontSee('Other Subscriber')
            ->assertDontSee(route('subscriber-recruitment.submit', $visitor->landing_page_slug), false);
    }

    public function test_missing_whatsapp_shows_profile_prompt_and_keeps_page_private(): void
    {
        $owner = $this->subscriber(['phone_number' => null]);

        $this->actingAs($owner)->get(route('subscriber-recruitment.index'))
            ->assertOk()->assertSee('Lengkapi nomor WhatsApp terlebih dahulu')
            ->assertDontSee('<iframe', false)->assertDontSee('Salin Link');
        $this->get(route('subscriber-recruitment.show', $owner->landing_page_slug))->assertNotFound();
        $this->post(route('subscriber-recruitment.submit', $owner->landing_page_slug), $this->lead())->assertNotFound();
        $this->get(route('subscriber-recruitment.thank-you', $owner->landing_page_slug))->assertNotFound();
    }

    public function test_expired_pending_inactive_and_unknown_owners_cannot_receive_public_submissions(): void
    {
        $expired = $this->subscriber(['name' => 'Expired']);
        $expired->subscriptions()->update(['ends_at' => now()->subSecond()]);
        $pending = $this->subscriber(['name' => 'Pending']);
        $pending->subscriptions()->update(['status' => 'pending']);
        $inactive = $this->subscriber(['name' => 'Inactive Member', 'status' => 'Inactive']);
        $withoutSubscription = User::factory()->create(['name' => 'No subscription', 'phone_number' => '081234567890']);

        foreach ([$expired->landing_page_slug, $pending->landing_page_slug, $inactive->landing_page_slug, $withoutSubscription->landing_page_slug, 'unknown-member'] as $slug) {
            $this->get(route('subscriber-recruitment.show', $slug))->assertNotFound();
            $this->post(route('subscriber-recruitment.submit', $slug), $this->lead())->assertNotFound();
            $this->get(route('subscriber-recruitment.thank-you', $slug))->assertNotFound();
        }
    }

    public function test_checkout_confirms_registration_only_after_verified_payment(): void
    {
        $owner = $this->subscriber();
        $other = $this->subscriber(['name' => 'Other', 'phone_number' => '089876543210']);

        $response = $this->post(route('subscriber-recruitment.submit', $owner->landing_page_slug), [
            ...$this->lead(),
            'user_id' => $other->id,
            'whatsapp_url' => $other->whatsapp_url,
            'gross_amount' => 1,
        ])->assertStatus(303);

        $lead = RecruitmentLead::sole();
        $parameters = [$owner->landing_page_slug, $lead->event_checkout_id];
        $checkout = route('subscriber-recruitment.payment.show', $parameters);
        $pay = route('subscriber-recruitment.payment.pay', $parameters);
        $return = route('subscriber-recruitment.payment.return', $parameters);
        $success = route('subscriber-recruitment.thank-you', $parameters);
        $contactAdmin = route('subscriber-recruitment.payment.contact-admin', $parameters);
        $response->assertRedirect($checkout);
        $this->get($checkout)->assertOk()
            ->assertSeeInOrder(['Harga kelas', 'Rp88.000', 'Biaya tambahan', 'Rp4.440', 'Total pembayaran', 'Rp92.440', 'Bayar'])
            ->assertSee('LGA-DST001-1')
            ->assertDontSee('Midtrans')->assertDontSee('Calon Mitra');
        $this->get($success)->assertRedirect($checkout);
        $this->get($return.'?transaction_status=pending')->assertRedirect($checkout);
        $this->get(route('subscriber-recruitment.thank-you', [$other->landing_page_slug, $lead->event_checkout_id]))->assertNotFound();
        $this->get(route('subscriber-recruitment.thank-you', $owner->landing_page_slug))->assertNotFound();

        config(['midtrans.server_key' => 'server-test', 'midtrans.client_key' => 'client-test']);
        $gateway = $this->mock(MidtransService::class);
        $gatewayUrl = 'https://app.sandbox.midtrans.com/snap/v2/vtweb/checkout-test';
        $gateway->shouldReceive('createSnapTransaction')->once()
            ->with(Mockery::on(fn ($payload) => $payload['transaction_details']['gross_amount'] === 92440
                && $payload['enabled_payments'] === ['bni_va']
                && array_column($payload['item_details'], 'price') === [88000, 4000, 440]
                && $payload['callbacks']['finish'] === $return))
            ->andReturn((object) ['token' => 'event-snap-token', 'redirect_url' => $gatewayUrl]);
        $this->post($pay, ['payment_method' => 'bni_va', 'gross_amount' => 1])->assertStatus(303)->assertRedirect($checkout);
        $this->post($pay)->assertStatus(303)->assertRedirect($checkout);
        $payment = $lead->eventPayments()->sole();

        $status = ['order_id' => $payment->midtrans_order_id, 'gross_amount' => '92440.00', 'status_code' => '200'];
        $gateway->shouldReceive('transactionStatus')->with($payment->midtrans_order_id)
            ->twice()->andReturn((object) ($status + ['transaction_status' => 'pending']), (object) ($status + ['transaction_status' => 'settlement']));
        $help = 'Halo DYNI, saya Calon Mitra, pembayaran saya untuk seminar DYNI belum berhasil. Boleh dibantu?';
        $this->get($return.'?transaction_status=settlement')
            ->assertRedirect('https://wa.me/628119717127?text='.rawurlencode($help))
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertSame('awaiting_payment', $lead->fresh()->event_payment_status);
        $inquiry = 'Halo DYNI, saya Calon Mitra, sudah mengisi pendaftaran seminar DYNI dan tertarik mengetahui lebih lanjut mengenai Memahami skema komisi. (Kode: '.$lead->registrationId().')';
        $this->get($contactAdmin.'?transaction_status=settlement')
            ->assertRedirect('https://wa.me/628119717127?text='.rawurlencode($inquiry));

        $this->get($return)->assertRedirect($success);
        $this->get($success)->assertOk()
            ->assertSee("Let's Grow Community", false)
            ->assertSee('Terima kasih sudah mendaftar!')
            ->assertSee('id="registration-whatsapp"', false)
            ->assertSee('href="'.$contactAdmin.'"', false)
            ->assertSee('Chat via WhatsApp')
            ->assertDontSee('wa.me', false)
            ->assertDontSee('Calon Mitra')
            ->assertDontSee('<form', false);
        $this->assertSame('paid', $lead->fresh()->event_payment_status);
        config(['recruitment.event_payment.class_amount' => 99000]);
        $confirmation = 'Halo DYNI, saya Calon Mitra, sudah mendaftar dan membayar Rp 88.000 untuk seminar DYNI. Saya bersedia menjadi peserta, boleh info lebih lanjut? (Kode: '.$lead->registrationId().')';
        $this->get($contactAdmin)->assertRedirect('https://wa.me/628119717127?text='.rawurlencode($confirmation))
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get($success)->assertOk();
        $this->post($pay)->assertStatus(303)->assertRedirect($checkout);
        $this->assertDatabaseCount('recruitment_leads', 1);
        $this->assertDatabaseHas('recruitment_leads', ['owner_user_id' => $owner->id, 'full_name' => 'Calon Mitra']);
    }

    public function test_event_webhook_verifies_order_amount_and_allows_retry_after_expiry(): void
    {
        $owner = $this->subscriber();
        $this->post(route('subscriber-recruitment.submit', $owner->landing_page_slug), $this->lead())->assertStatus(303);
        $lead = RecruitmentLead::sole();
        $pay = route('subscriber-recruitment.payment.pay', [$owner->landing_page_slug, $lead->event_checkout_id]);
        config(['midtrans.server_key' => 'server-test', 'midtrans.client_key' => 'client-test']);
        $gateway = $this->mock(MidtransService::class);
        $gateway->shouldReceive('createSnapTransaction')->twice()->andReturn((object) ['token' => 'event-test', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/event-test']);
        $this->post($pay, ['payment_method' => 'bni_va'])->assertStatus(303);
        $expired = $lead->eventPayments()->sole();
        $gateway->shouldReceive('transactionStatus')->once()->with($expired->midtrans_order_id)
            ->andReturn((object) ['order_id' => $expired->midtrans_order_id, 'gross_amount' => '92440.00', 'transaction_status' => 'expire']);
        $help = 'Halo DYNI, saya Calon Mitra, pembayaran saya untuk seminar DYNI belum berhasil. Boleh dibantu?';
        $this->get(route('subscriber-recruitment.payment.return', [$owner->landing_page_slug, $lead->event_checkout_id]))
            ->assertRedirect('https://wa.me/628119717127?text='.rawurlencode($help));
        $this->assertSame('expired', $expired->fresh()->status);
        $this->assertSame('expired', $lead->fresh()->event_payment_status);

        $this->post($pay, ['payment_method' => 'bni_va'])->assertStatus(303);
        $payment = $lead->eventPayments()->latest('id')->first();
        $this->assertNotSame($expired->midtrans_order_id, $payment->midtrans_order_id);
        $notification = ['order_id' => $payment->midtrans_order_id, 'status_code' => '200', 'gross_amount' => '92440.00'];
        $endpoint = route('payments.midtrans.notification');
        $this->postJson($endpoint, $notification + ['signature_key' => 'invalid'])->assertForbidden();
        $notification['signature_key'] = hash('sha512', implode('', $notification).'server-test');
        $status = (object) ['order_id' => $payment->midtrans_order_id, 'status_code' => '200', 'gross_amount' => '92440.00', 'transaction_status' => 'settlement'];
        $wrongAmount = clone $status;
        $wrongAmount->gross_amount = '88000.00';
        $gateway->shouldReceive('transactionStatus')->with($payment->midtrans_order_id)->times(3)->andReturn($wrongAmount, $status, $status);
        $this->postJson($endpoint, $notification)->assertUnprocessable();
        $this->assertSame('awaiting_payment', $lead->fresh()->event_payment_status);
        $this->postJson($endpoint, $notification)->assertOk();
        $paidAt = $lead->fresh()->event_paid_at;
        $this->travel(1)->minutes();
        $this->postJson($endpoint, $notification)->assertOk();
        $this->assertTrue($paidAt->equalTo($lead->fresh()->event_paid_at));
    }

    public function test_failed_payment_opens_a_whatsapp_help_draft_and_can_be_retried(): void
    {
        $owner = $this->subscriber();
        $name = 'Rina & Budi';
        $this->post(route('subscriber-recruitment.submit', $owner->landing_page_slug), [
            ...$this->lead(), 'full_name' => $name,
        ])->assertStatus(303);
        $lead = RecruitmentLead::sole();
        $parameters = [$owner->landing_page_slug, $lead->event_checkout_id];
        $checkout = route('subscriber-recruitment.payment.show', $parameters);
        $pay = route('subscriber-recruitment.payment.pay', $parameters);
        $return = route('subscriber-recruitment.payment.return', $parameters);
        config(['midtrans.server_key' => 'server-test', 'midtrans.client_key' => 'client-test']);
        $gateway = $this->mock(MidtransService::class);
        $gateway->shouldReceive('createSnapTransaction')->twice()->andReturn((object) [
            'token' => 'event-test', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/event-test',
        ]);
        $this->post($pay, ['payment_method' => 'bni_va'])->assertStatus(303)->assertRedirect($checkout);
        $payment = $lead->eventPayments()->sole();
        $gateway->shouldReceive('transactionStatus')->once()->with($payment->midtrans_order_id)->andReturn((object) [
            'order_id' => $payment->midtrans_order_id, 'gross_amount' => '92440.00', 'transaction_status' => 'deny',
        ]);

        $help = "Halo DYNI, saya {$name}, pembayaran saya untuk seminar DYNI belum berhasil. Boleh dibantu?";
        $this->get($return)->assertRedirect('https://wa.me/628119717127?text='.rawurlencode($help));
        $this->assertSame('failed', $lead->fresh()->event_payment_status);
        $this->get($checkout)->assertOk()->assertSee('Pembayaran sebelumnya tidak selesai.')
            ->assertSee('Chat via WhatsApp')->assertViewHas('checkoutWhatsappUrl', $return);
        $this->post($pay, ['payment_method' => 'bni_va'])->assertStatus(303)->assertRedirect($checkout);
        $this->assertDatabaseCount('recruitment_event_payments', 2);
    }

    public function test_checkout_back_dialog_links_to_the_landing_page_and_drafts_a_message_to_dyni(): void
    {
        $owner = $this->subscriber();
        $name = 'Rina & Budi';
        $interest = 'Mengenal detail produk & principal';
        $this->post(route('subscriber-recruitment.submit', $owner->landing_page_slug), [
            ...$this->lead(), 'full_name' => $name, 'interest' => $interest,
        ])->assertStatus(303);

        $lead = RecruitmentLead::sole();
        $parameters = [$owner->landing_page_slug, $lead->event_checkout_id];
        $landingUrl = route('subscriber-recruitment.show', $owner->landing_page_slug);
        $contactUrl = route('subscriber-recruitment.payment.contact-admin', $parameters);
        $this->get(route('subscriber-recruitment.payment.show', $parameters))->assertOk()
            ->assertSee('aria-controls="checkout-back-dialog"', false)
            ->assertSee('Apakah anda yakin ingin kembali?')
            ->assertSee('href="'.$landingUrl.'">Ya</a>', false)
            ->assertSee('href="'.$contactUrl.'"', false)
            ->assertSee('Tanya Admin Untuk Info Lebih Detail')
            ->assertDontSee($name);

        $message = "Halo DYNI, saya {$name}, sudah mengisi pendaftaran seminar DYNI dan tertarik mengetahui lebih lanjut mengenai {$interest}. (Kode: {$lead->registrationId()})";
        $this->get($contactUrl.'?full_name=Nama+Lain&interest=Topik+Lain')
            ->assertRedirect('https://wa.me/628119717127?text='.rawurlencode($message))
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get(route('subscriber-recruitment.payment.contact-admin', ['slug-lain', $lead->event_checkout_id]))
            ->assertNotFound();
        $this->assertDatabaseCount('recruitment_event_payments', 0);
    }

    public function test_form_displays_optional_whatsapp_consent_and_payment_instructions(): void
    {
        $owner = $this->subscriber();

        $this->get(route('subscriber-recruitment.show', $owner->landing_page_slug))
            ->assertOk()
            ->assertDontSee('Saya menyetujui penggunaan data')
            ->assertDontSee('Informasi penggunaan data')
            ->assertDontSee('name="consent"', false)
            ->assertSee('name="whatsapp_consent"', false)
            ->assertSee('Saya bersedia dihubungi melalui WhatsApp')
            ->assertSee('Lanjutkan ke pembayaran setelah mengirim form.')
            ->assertDontSee('diarahkan ke WhatsApp')
            ->assertDontSee('pesan yang sudah terisi');
    }

    public function test_interest_topic_is_optional(): void
    {
        $owner = $this->subscriber();
        $data = $this->lead();
        unset($data['interest']);

        $this->post(route('subscriber-recruitment.submit', $owner->landing_page_slug), $data)
            ->assertStatus(303)->assertSessionHasNoErrors();

        $lead = RecruitmentLead::sole();
        $message = 'Halo DYNI, saya Calon Mitra, sudah mengisi pendaftaran seminar DYNI dan tertarik mengetahui lebih lanjut mengenai seminar ini. (Kode: '.$lead->registrationId().')';
        $this->get(route('subscriber-recruitment.payment.contact-admin', [$owner->landing_page_slug, $lead->event_checkout_id]))
            ->assertRedirect('https://wa.me/628119717127?text='.rawurlencode($message));
    }

    public function test_form_requires_valid_contact_details(): void
    {
        $owner = $this->subscriber();
        $url = route('subscriber-recruitment.show', $owner->landing_page_slug);

        $this->post(route('subscriber-recruitment.submit', $owner->landing_page_slug), [
            'full_name' => '', 'phone_number' => 'not-a-phone', 'domicile' => '', 'activity' => 'Unknown', 'interest' => 'Unknown',
        ])->assertRedirect($url.'#form-minat')
            ->assertSessionHasErrors(['full_name', 'phone_number', 'domicile', 'activity', 'interest'])
            ->assertSessionDoesntHaveErrors('consent');

        $this->get($url)->assertOk()->assertSee('Periksa kembali data Anda.')
            ->assertSee('Gunakan nomor WhatsApp Indonesia yang valid')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="not-a-phone"', false);
    }

    public function test_product_landing_page_remains_available_alongside_recruitment_page(): void
    {
        $owner = $this->subscriber();

        $this->get(route('subscriber-landing.show', $owner->landing_page_slug))
            ->assertOk()->assertSee('Kalkulator Hemat Galon');
        $this->get(route('subscriber-recruitment.show', $owner->landing_page_slug))
            ->assertOk()->assertSee('FORM MINAT');
    }

    public function test_malformed_form_values_render_errors_without_breaking_the_page(): void
    {
        $owner = $this->subscriber();

        $this->post(route('subscriber-recruitment.submit', $owner->landing_page_slug), [
            ...$this->lead(),
            'full_name' => ['unexpected'],
            'phone_number' => ['unexpected'],
            'domicile' => ['unexpected'],
        ])->assertSessionHasErrors(['full_name', 'phone_number', 'domicile']);

        $this->get(route('subscriber-recruitment.show', $owner->landing_page_slug))
            ->assertOk()->assertSee('Periksa kembali data Anda.');
    }

    private function subscriber(array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'name' => 'Nadia Putri', 'full_name' => 'Nadia Putri', 'dst_code' => 'DST001',
            'status' => 'Active', 'phone_number' => '0812-3456-7890',
        ], $attributes));
        $user->assignRole(Role::firstOrCreate(['name' => 'Health Planner']));
        Subscription::create([
            'user_id' => $user->id, 'duration_months' => 3, 'amount' => 150000,
            'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(),
        ]);

        return $user;
    }

    private function lead(): array
    {
        return [
            'full_name' => 'Calon Mitra', 'phone_number' => '+62 813-2345-6789', 'domicile' => 'Jakarta Selatan',
            'activity' => 'Karyawan', 'interest' => 'Memahami skema komisi',
        ];
    }
}
