<?php
class VerificationRequestException extends RuntimeException
{
    public string $reason;
    public function __construct(string $reason, string $message, int $status)
    {
        parent::__construct($message, $status);
        $this->reason = $reason;
    }
}

class AttendanceException extends RuntimeException
{
    public string $reason;

    public function __construct(string $reason, string $message, int $status)
    {
        parent::__construct($message, $status);
        $this->reason = $reason;
    }
}

class ActivityHistoryException extends RuntimeException
{
}

class ActivityManagementException extends RuntimeException
{
    public string $reason;

    public function __construct(string $reason, string $message, int $status)
    {
        parent::__construct($message, $status);
        $this->reason = $reason;
    }
}

class ActivityMonitoringException extends RuntimeException
{
}

class PublicationException extends RuntimeException
{
    public string $reason;

    public function __construct(string $reason, string $message, int $status)
    {
        parent::__construct($message, $status);
        $this->reason = $reason;
    }
}

class ActivityRegistrationException extends RuntimeException
{
    public string $reason;

    public function __construct(string $reason, string $message, int $httpStatus)
    {
        parent::__construct($message, $httpStatus);
        $this->reason = $reason;
    }
}

class AdminAccountException extends RuntimeException
{
    public string $reason;
    public function __construct(string $reason, string $message, int $status)
    {
        parent::__construct($message, $status);
        $this->reason = $reason;
    }
}

class AdminUserDirectoryException extends RuntimeException
{
}

class RegistrationReviewException extends RuntimeException
{
    public string $reason;

    public function __construct(string $reason, string $message, int $status)
    {
        parent::__construct($message, $status);
        $this->reason = $reason;
    }
}
