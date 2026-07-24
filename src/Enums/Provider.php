<?php

namespace VnusWilliams\CashierKPay\Enums;

enum Provider: string
{
    // Bénin
    case MTN_MOMO_BEN = 'MTN_MOMO_BEN';
    case MOOV_BEN = 'MOOV_BEN';

    // Cameroun
    case MTN_MOMO_CMR = 'MTN_MOMO_CMR';
    case ORANGE_CMR = 'ORANGE_CMR';

    // Côte d'Ivoire
    case MTN_MOMO_CIV = 'MTN_MOMO_CIV';
    case ORANGE_CIV = 'ORANGE_CIV';

    // RD Congo
    case VODACOM_MPESA_COD = 'VODACOM_MPESA_COD';
    case AIRTEL_COD = 'AIRTEL_COD';
    case ORANGE_COD = 'ORANGE_COD';

    // Gabon
    case AIRTEL_GAB = 'AIRTEL_GAB';

    // Kenya
    case MPESA_KEN = 'MPESA_KEN';

    // Congo
    case AIRTEL_COG = 'AIRTEL_COG';
    case MTN_MOMO_COG = 'MTN_MOMO_COG';

    // Rwanda
    case AIRTEL_RWA = 'AIRTEL_RWA';
    case MTN_MOMO_RWA = 'MTN_MOMO_RWA';

    // Sénégal
    case FREE_SEN = 'FREE_SEN';
    case ORANGE_SEN = 'ORANGE_SEN';

    // Sierra Leone
    case ORANGE_SLE = 'ORANGE_SLE';

    // Ouganda
    case AIRTEL_OAPI_UGA = 'AIRTEL_OAPI_UGA';
    case MTN_MOMO_UGA = 'MTN_MOMO_UGA';

    // Zambie
    case AIRTEL_OAPI_ZMB = 'AIRTEL_OAPI_ZMB';
    case MTN_MOMO_ZMB = 'MTN_MOMO_ZMB';
    case ZAMTEL_ZMB = 'ZAMTEL_ZMB';

    /**
     * Get the human-readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::MTN_MOMO_BEN => 'MTN Mobile Money (Bénin)',
            self::MOOV_BEN => 'Moov (Bénin)',
            self::MTN_MOMO_CMR => 'MTN Mobile Money (Cameroun)',
            self::ORANGE_CMR => 'Orange Money (Cameroun)',
            self::MTN_MOMO_CIV => 'MTN Mobile Money (Côte d\'Ivoire)',
            self::ORANGE_CIV => 'Orange Money (Côte d\'Ivoire)',
            self::VODACOM_MPESA_COD => 'Vodacom M-Pesa (RD Congo)',
            self::AIRTEL_COD => 'Airtel (RD Congo)',
            self::ORANGE_COD => 'Orange (RD Congo)',
            self::AIRTEL_GAB => 'Airtel (Gabon)',
            self::MPESA_KEN => 'M-Pesa (Kenya)',
            self::AIRTEL_COG => 'Airtel (Congo)',
            self::MTN_MOMO_COG => 'MTN Mobile Money (Congo)',
            self::AIRTEL_RWA => 'Airtel (Rwanda)',
            self::MTN_MOMO_RWA => 'MTN Mobile Money (Rwanda)',
            self::FREE_SEN => 'Free (Sénégal)',
            self::ORANGE_SEN => 'Orange Money (Sénégal)',
            self::ORANGE_SLE => 'Orange (Sierra Leone)',
            self::AIRTEL_OAPI_UGA => 'Airtel (Ouganda)',
            self::MTN_MOMO_UGA => 'MTN Mobile Money (Ouganda)',
            self::AIRTEL_OAPI_ZMB => 'Airtel (Zambie)',
            self::MTN_MOMO_ZMB => 'MTN Mobile Money (Zambie)',
            self::ZAMTEL_ZMB => 'Zamtel (Zambie)',
        };
    }

    /**
     * Get the country ISO code.
     */
    public function country(): string
    {
        return match ($this) {
            self::MTN_MOMO_BEN, self::MOOV_BEN => 'BEN',
            self::MTN_MOMO_CMR, self::ORANGE_CMR => 'CMR',
            self::MTN_MOMO_CIV, self::ORANGE_CIV => 'CIV',
            self::VODACOM_MPESA_COD, self::AIRTEL_COD, self::ORANGE_COD => 'COD',
            self::AIRTEL_GAB => 'GAB',
            self::MPESA_KEN => 'KEN',
            self::AIRTEL_COG, self::MTN_MOMO_COG => 'COG',
            self::AIRTEL_RWA, self::MTN_MOMO_RWA => 'RWA',
            self::FREE_SEN, self::ORANGE_SEN => 'SEN',
            self::ORANGE_SLE => 'SLE',
            self::AIRTEL_OAPI_UGA, self::MTN_MOMO_UGA => 'UGA',
            self::AIRTEL_OAPI_ZMB, self::MTN_MOMO_ZMB, self::ZAMTEL_ZMB => 'ZMB',
        };
    }

    /**
     * Get the currency for this provider.
     */
    public function currency(): string
    {
        return match ($this->country()) {
            'CMR', 'GAB', 'COG' => 'XAF',
            'BEN', 'CIV', 'SEN' => 'XOF',
            'KEN' => 'KES',
            'COD' => 'CDF',
            'RWA' => 'RWF',
            'SLE' => 'SLE',
            'UGA' => 'UGX',
            'ZMB' => 'ZMW',
        };
    }

    /**
     * Get providers for a specific country.
     *
     * @return array<int, Provider>
     */
    public static function forCountry(string $countryCode): array
    {
        return array_filter(
            self::cases(),
            fn (Provider $provider) => $provider->country() === $countryCode
        );
    }
}
