<?php

namespace App\Services;

// Token gagal diverifikasi: signature tidak cocok, format
// rusak, atau masa berlaku sudah lewat.
class JwtException extends \Exception
{
}
