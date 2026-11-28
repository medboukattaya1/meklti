<?php
/** QR code generation + file output for restaurants. */
class QRCodeService
{
    private string $level = 'M';

    public function generate(array $restaurant): string
    {
        $this->ensureDir();
        $url = url('r/' . $restaurant['slug']);
        $enc = new QREncoder($this->level);
        $png = $enc->toPng($url, 10, 4);
        $file = $this->pathFor($restaurant['id']);
        file_put_contents($file, $png);
        return 'uploads/qr/' . $restaurant['id'] . '.png';
    }

    public function pathFor(string $restaurantId): string
    {
        $this->ensureDir();
        return QR_PATH . '/' . basename($restaurantId) . '.png';
    }

    public function exists(string $restaurantId): bool
    {
        return file_exists($this->pathFor($restaurantId));
    }

    public function webPath(string $restaurantId): string
    {
        return 'uploads/qr/' . basename($restaurantId) . '.png';
    }

    public function svgFor(string $url): string
    {
        $enc = new QREncoder($this->level);
        return $enc->toSvg($url, 4);
    }

    private function ensureDir(): void
    {
        if (!is_dir(QR_PATH)) {
            @mkdir(QR_PATH, 0775, true);
        }
    }
}
