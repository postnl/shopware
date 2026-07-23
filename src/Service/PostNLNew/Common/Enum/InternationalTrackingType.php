<?php
declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\Enum;

enum InternationalTrackingType: string
{
    case Untracked = 'untracked';
    case TrackTrace = 'track_trace';
    case Insured = 'insured';
    case InsuredPlus = 'insured_plus';

}
