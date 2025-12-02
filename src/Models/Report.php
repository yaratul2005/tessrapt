<?php

namespace Chatopia\Models;

use Chatopia\Database;

/**
 * Report Model
 * Handles user and message reporting
 */
class Report
{
    private int $id;
    private int $reporterUserId;
    private int $reportedUserId;
    private ?int $messageId = null;
    private string $reportCategory;
    private string $description;
    private string $status = 'pending';
    private ?string $adminNotes = null;
    private ?int $resolvedByAdminId = null;
    private string $createdAt;
    private string $updatedAt;

    /**
     * Create a new report
     */
    public static function create(
        int $reporterUserId,
        int $reportedUserId,
        string $reportCategory,
        string $description,
        ?int $messageId = null
    ): ?self {
        try {
            $reportId = Database::insert('user_reports', [
                'reporter_user_id' => $reporterUserId,
                'reported_user_id' => $reportedUserId,
                'message_id' => $messageId,
                'report_category' => $reportCategory,
                'description' => $description,
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            return self::getById((int)$reportId);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get report by ID
     */
    public static function getById(int $id): ?self
    {
        $row = Database::fetchOne('SELECT * FROM user_reports WHERE id = ?', [$id]);
        
        if (!$row) {
            return null;
        }

        $report = new self();
        $report->hydrate($row);
        return $report;
    }

    /**
     * Get all reports with filters
     */
    public static function getAll(string $status = 'pending', int $limit = 20, int $offset = 0): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM user_reports WHERE status = ? ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$status, $limit, $offset]
        );

        $reports = [];
        foreach ($rows as $row) {
            $report = new self();
            $report->hydrate($row);
            $reports[] = $report;
        }

        return $reports;
    }

    /**
     * Update report status
     */
    public function updateStatus(string $status, ?int $adminId = null, ?string $adminNotes = null): bool
    {
        $data = [
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($adminId) {
            $data['resolved_by_admin_id'] = $adminId;
        }

        if ($adminNotes) {
            $data['admin_notes'] = $adminNotes;
        }

        return Database::update('user_reports', $data, ['id' => $this->id]) > 0;
    }

    /**
     * Get reports for a user
     */
    public static function getReportsAgainstUser(int $userId, int $limit = 20): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM user_reports WHERE reported_user_id = ? ORDER BY created_at DESC LIMIT ?',
            [$userId, $limit]
        );

        $reports = [];
        foreach ($rows as $row) {
            $report = new self();
            $report->hydrate($row);
            $reports[] = $report;
        }

        return $reports;
    }

    /**
     * Hydrate object from database row
     */
    private function hydrate(array $row): void
    {
        $this->id = (int)$row['id'];
        $this->reporterUserId = (int)$row['reporter_user_id'];
        $this->reportedUserId = (int)$row['reported_user_id'];
        $this->messageId = $row['message_id'] ? (int)$row['message_id'] : null;
        $this->reportCategory = $row['report_category'];
        $this->description = $row['description'];
        $this->status = $row['status'];
        $this->adminNotes = $row['admin_notes'] ?? null;
        $this->resolvedByAdminId = $row['resolved_by_admin_id'] ? (int)$row['resolved_by_admin_id'] : null;
        $this->createdAt = $row['created_at'];
        $this->updatedAt = $row['updated_at'];
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'reporter_user_id' => $this->reporterUserId,
            'reported_user_id' => $this->reportedUserId,
            'message_id' => $this->messageId,
            'report_category' => $this->reportCategory,
            'description' => $this->description,
            'status' => $this->status,
            'admin_notes' => $this->adminNotes,
            'resolved_by_admin_id' => $this->resolvedByAdminId,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    // Getters
    public function getId(): int { return $this->id; }
    public function getReporterUserId(): int { return $this->reporterUserId; }
    public function getReportedUserId(): int { return $this->reportedUserId; }
    public function getMessageId(): ?int { return $this->messageId; }
    public function getReportCategory(): string { return $this->reportCategory; }
    public function getDescription(): string { return $this->description; }
    public function getStatus(): string { return $this->status; }
    public function getAdminNotes(): ?string { return $this->adminNotes; }
    public function getResolvedByAdminId(): ?int { return $this->resolvedByAdminId; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
}
