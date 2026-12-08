<?php

namespace App\Services\Profile;

use RuntimeException;

/** A profile or dependant row that the server refuses (SD-F0-17). Nothing is stored. */
final class RowRejected extends RuntimeException
{
}
