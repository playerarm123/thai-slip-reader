<?php

namespace Playerarm123\SlipReader\Slip;

enum TransactorType:string
{
    case Sender = 'sender';
    case Receiver = 'receiver';
}
