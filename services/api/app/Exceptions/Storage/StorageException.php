<?php

namespace App\Exceptions\Storage;

use RuntimeException;

/**
 * Base class for all storage provider exceptions.
 * Catch this to handle any storage failure generically.
 */
class StorageException extends RuntimeException {}
