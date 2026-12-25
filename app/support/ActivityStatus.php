<?php
// One read-time lifecycle rule for lists, counts and filters; never mutates an activity on GET.
class ActivityStatus
{
    public const LABELS = ['draft' => 'Draft', 'active' => 'Aktif', 'completed' => 'Selesai'];

    public static function sql(string $alias = 'a', ?string $asOf = null): string
    {
        if (!preg_match('/^[a-z_]+$/D', $alias)
            || ($asOf !== null && !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $asOf))) {
            throw new InvalidArgumentException('Invalid internal status expression.');
        }
        $time = $asOf === null ? 'NOW()' : "'$asOf'";
        return "(CASE WHEN $alias.status='active' AND $alias.publication_status='approved'
            AND COALESCE($alias.selesai_at,$alias.mulai_at)<=$time THEN 'completed' ELSE $alias.status END)";
    }
}
