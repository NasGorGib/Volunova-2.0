<?php
class AdminUserController
{
    private AdminUserDirectory $directory;

    public function __construct(AdminUserDirectory $directory) { $this->directory = $directory; }

    public function read(array $query): array
    {
        try {
            return ['ok' => true, 'message' => '', 'status' => 200] + $this->directory->read($query);
        } catch (AdminUserDirectoryException $error) {
            return ['ok' => false, 'message' => $error->getMessage(), 'status' => $error->getCode(),
                'code' => $error->getCode() === 404 ? 'USER_NOT_FOUND' : 'INVALID_USER_FILTER'];
        } catch (Throwable $error) {
            error_log('Volunova admin users: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'Data pengguna belum dapat dimuat. Silakan coba lagi.', 'code' => 'USER_DIRECTORY_FAILED', 'status' => 500];
        }
    }
}
