<?php

namespace Playerarm123\SlipReader\Slip;

enum SlipProvider :string
{
    case Bank = 'bank';
    case TrueWallet = 'true_wallet';
}
