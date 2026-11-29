<?php
/** Public restaurant page + QR download endpoints. */
class QRController
{
    private RestaurantService $restaurants;

    public function __construct()
    {
        $this->restaurants = new RestaurantService();
    }

    private function mine(): array
    {
        $r = $this->restaurants->forOwner(current_user()['id']);
        if (!$r)
            redirect('onboarding');
        return $r;
    }

    public function downloadPng(): void
    {
        $r = $this->mine();
        $this->restaurants->qrRefresh($r);
        $file = (new QRCodeService())->pathFor($r['id']);
        header('Content-Type: image/png');
        header('Content-Disposition: attachment; filename="meklti-qr-' . $r['slug'] . '.png"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }

    public function downloadSvg(): void
    {
        $r = $this->mine();
        $svg = (new QRCodeService())->svgFor($this->restaurants->publicUrl($r));
        header('Content-Type: image/svg+xml');
        header('Content-Disposition: attachment; filename="meklti-qr-' . $r['slug'] . '.svg"');
        echo $svg;
        exit;
    }
}
