<?php

namespace App\Exceptions\Storage;

/** Thrown when the storage provider is unreachable or returns a server error. */
class StorageUnavailableException extends StorageException {}
