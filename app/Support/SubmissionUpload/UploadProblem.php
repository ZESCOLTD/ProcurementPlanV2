<?php

namespace App\Support\SubmissionUpload;

use RuntimeException;

/** A problem with the upload as a whole. The message is written for the person uploading. */
class UploadProblem extends RuntimeException
{
}
