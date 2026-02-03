<?php
class SearchSanitizer {
    /**
     * Sanitizes search input using native PHP functions
     */
    public static function clean($input) {
        // Convert to string and trim whitespace
        $cleaned = trim((string)$input);

        // Remove HTML tags
        $cleaned = strip_tags($cleaned);

        // Remove multiple spaces
        $cleaned = preg_replace('/\s+/', ' ', $cleaned);

        // Remove null bytes and other dangerous characters
        $cleaned = str_replace(
            ['%00', "\0", "\x00", "\000", '%0A', '%0D', '%1a'],
            '',
            $cleaned
        );

        // Limit length
        $cleaned = substr($cleaned, 0, 100);

        return $cleaned;
    }

    /**
     * Specifically for CAS numbers (format: xxxxx-xx-x)
     */
    public static function cleanCAS($input) {
        $cleaned = self::clean($input);
        // Only allow numbers and hyphens
        $cleaned = preg_replace('/[^0-9\-]/', '', $cleaned);
        return $cleaned;
    }

    /**
     * Specifically for barcodes
     */
    public static function cleanBarcode($input) {
        $cleaned = self::clean($input);
        // Only allow alphanumeric characters and hyphens
        $cleaned = preg_replace('/[^a-zA-Z0-9\-]/', '', $cleaned);
        return $cleaned;
    }
}
