<?php

namespace App\Exceptions\Storage;

/** Thrown when a request to the storage provider times out. */
class StorageTimeoutException extends StorageUnavailableException {}
