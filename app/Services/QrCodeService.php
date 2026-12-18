<?php

namespace App\Services;

use App\Models\Machine;
use App\Models\OrgUnit;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QrCodeService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Build the URL printed on a label. It always starts with APP_URL, not with the host of the request.
     */
    public function url(Machine|OrgUnit $subject): string
    {
        $path = $subject instanceof Machine
            ? route('scan.machine', $subject->qr_token, false)
            : route('scan.org-unit', $subject->qr_token, false);

        return rtrim((string) config('app.url'), '/').$path;
    }

    public function svg(Machine|OrgUnit $subject): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(220, 2), new SvgImageBackEnd));

        return Str::after($writer->writeString($this->url($subject)), "?>\n");
    }

    /**
     * Replace a lost label. The old label stops working immediately.
     */
    public function regenerate(Machine|OrgUnit $subject, User $actor): void
    {
        DB::transaction(function () use ($subject, $actor) {
            $subject->forceFill(['qr_token' => $subject::newQrToken()])->save();
            $this->audit->record($actor, $subject, 'qr.regenerated');
        });
    }

    /**
     * Determine whether phones in the hospital cannot open the labels, because APP_URL is a local address.
     */
    public function hasLocalUrl(): bool
    {
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

        return in_array($host, ['', 'localhost', '127.0.0.1', '[::1]'], true) || Str::endsWith($host, ['.test', '.localhost', '.local']);
    }
}
