<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $triggerNames = [
        'tcms_group_bu_guard', 'tcms_classroom_bu_guard',
        'tcms_enrollment_bi_guard', 'tcms_enrollment_bu_guard',
        'tcms_session_bi_guard', 'tcms_session_bu_guard',
        'tcms_agreement_bi_guard', 'tcms_agreement_bu_guard',
        'tcms_compensation_bi_guard', 'tcms_compensation_bu_guard',
        'tcms_adjustment_bi_guard', 'tcms_adjustment_bu_immutable', 'tcms_adjustment_bd_immutable',
        'tcms_payment_reversal_bi_guard', 'tcms_payment_reversal_bu_immutable', 'tcms_payment_reversal_bd_immutable',
        'tcms_payment_bu_immutable', 'tcms_payment_bd_immutable',
        'tcms_trainer_payment_bu_immutable', 'tcms_trainer_payment_bd_immutable',
        'tcms_allocation_bi_guard', 'tcms_allocation_bu_immutable', 'tcms_allocation_bd_immutable',
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->triggerNames as $name) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$name}");
        }

        foreach ($this->triggerSql() as $sql) {
            DB::unprepared($sql);
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        foreach (array_reverse($this->triggerNames) as $name) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$name}");
        }
    }

    private function triggerSql(): array
    {
        return [
            <<<'SQL'
CREATE TRIGGER tcms_group_bu_guard BEFORE UPDATE ON training_groups FOR EACH ROW
BEGIN
    DECLARE v_enrolled INT DEFAULT 0;
    DECLARE v_outside INT DEFAULT 0;
    SELECT COUNT(*) INTO v_enrolled FROM enrollments WHERE training_group_id = OLD.id AND status IN ('pending', 'active');
    IF NEW.capacity < v_enrolled THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Group capacity cannot be below pending and active enrollments';
    END IF;
    SELECT COUNT(*) INTO v_outside FROM training_sessions
      WHERE training_group_id = OLD.id
        AND (DATE(starts_at) < NEW.start_date OR DATE(ends_at) > NEW.end_date);
    IF v_outside > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Group dates cannot exclude existing sessions';
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_classroom_bu_guard BEFORE UPDATE ON classrooms FOR EACH ROW
BEGIN
    DECLARE v_invalid INT DEFAULT 0;
    IF NEW.capacity < OLD.capacity THEN
        SELECT COUNT(*) INTO v_invalid FROM (
            SELECT s.id
            FROM training_sessions s
            JOIN enrollments e ON e.training_group_id = s.training_group_id AND e.status IN ('pending', 'active')
            WHERE s.classroom_id = OLD.id AND s.status <> 'cancelled'
            GROUP BY s.id
            HAVING COUNT(e.id) > NEW.capacity
        ) AS invalid_sessions;
        IF v_invalid > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Classroom capacity cannot be below group enrollment';
        END IF;
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_enrollment_bi_guard BEFORE INSERT ON enrollments FOR EACH ROW
BEGIN
    DECLARE v_capacity INT;
    DECLARE v_count INT DEFAULT 0;
    DECLARE v_invalid INT DEFAULT 0;
    DECLARE v_lock BIGINT UNSIGNED;
    SELECT id INTO v_lock FROM training_groups WHERE id = NEW.training_group_id FOR UPDATE;
    SELECT capacity INTO v_capacity FROM training_groups WHERE id = NEW.training_group_id;
    IF NEW.status IN ('pending', 'active') THEN
        SELECT COUNT(*) INTO v_count FROM enrollments
          WHERE training_group_id = NEW.training_group_id AND status IN ('pending', 'active');
        IF v_count + 1 > v_capacity THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Training group capacity has been reached';
        END IF;
        SELECT COUNT(*) INTO v_invalid FROM training_sessions s JOIN classrooms c ON c.id = s.classroom_id
          WHERE s.training_group_id = NEW.training_group_id AND s.status <> 'cancelled'
            AND c.capacity < v_count + 1;
        IF v_invalid > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Enrollment would exceed a scheduled classroom capacity';
        END IF;
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_enrollment_bu_guard BEFORE UPDATE ON enrollments FOR EACH ROW
BEGIN
    DECLARE v_capacity INT;
    DECLARE v_count INT DEFAULT 0;
    DECLARE v_invalid INT DEFAULT 0;
    DECLARE v_lock BIGINT UNSIGNED;
    IF NEW.student_id <> OLD.student_id OR NEW.training_group_id <> OLD.training_group_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Enrollment identity and group are immutable';
    END IF;
    SELECT id INTO v_lock FROM training_groups WHERE id = OLD.training_group_id FOR UPDATE;
    IF NEW.status IN ('pending', 'active') AND OLD.status NOT IN ('pending', 'active') THEN
        SELECT capacity INTO v_capacity FROM training_groups WHERE id = OLD.training_group_id;
        SELECT COUNT(*) INTO v_count FROM enrollments
          WHERE training_group_id = OLD.training_group_id AND status IN ('pending', 'active') AND id <> OLD.id;
        IF v_count + 1 > v_capacity THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Training group capacity has been reached';
        END IF;
        SELECT COUNT(*) INTO v_invalid FROM training_sessions s JOIN classrooms c ON c.id = s.classroom_id
          WHERE s.training_group_id = OLD.training_group_id AND s.status <> 'cancelled'
            AND c.capacity < v_count + 1;
        IF v_invalid > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Enrollment would exceed a scheduled classroom capacity';
        END IF;
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_session_bi_guard BEFORE INSERT ON training_sessions FOR EACH ROW
BEGIN
    DECLARE v_start DATE;
    DECLARE v_end DATE;
    DECLARE v_group_capacity INT;
    DECLARE v_room_capacity INT;
    DECLARE v_students INT DEFAULT 0;
    DECLARE v_conflicts INT DEFAULT 0;
    DECLARE v_lock BIGINT UNSIGNED;
    SELECT id INTO v_lock FROM training_groups WHERE id = NEW.training_group_id FOR UPDATE;
    SELECT start_date, end_date, capacity INTO v_start, v_end, v_group_capacity FROM training_groups WHERE id = NEW.training_group_id;
    IF DATE(NEW.starts_at) < v_start OR DATE(NEW.ends_at) > v_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Session must fall within its group dates';
    END IF;
    SELECT id INTO v_lock FROM trainers WHERE id = NEW.trainer_id FOR UPDATE;
    SELECT id INTO v_lock FROM classrooms WHERE id = NEW.classroom_id FOR UPDATE;
    SELECT capacity INTO v_room_capacity FROM classrooms WHERE id = NEW.classroom_id;
    SELECT COUNT(*) INTO v_students FROM enrollments WHERE training_group_id = NEW.training_group_id AND status IN ('pending', 'active');
    IF v_students > v_group_capacity OR v_students > v_room_capacity THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Group enrollment exceeds group or classroom capacity';
    END IF;
    IF NEW.status <> 'cancelled' THEN
        SELECT COUNT(*) INTO v_conflicts FROM training_sessions s
          WHERE s.status <> 'cancelled'
            AND (s.trainer_id = NEW.trainer_id OR s.classroom_id = NEW.classroom_id)
            AND s.starts_at < NEW.ends_at AND s.ends_at > NEW.starts_at;
        IF v_conflicts > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Trainer or classroom schedule conflict';
        END IF;
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_session_bu_guard BEFORE UPDATE ON training_sessions FOR EACH ROW
BEGIN
    DECLARE v_start DATE;
    DECLARE v_end DATE;
    DECLARE v_group_capacity INT;
    DECLARE v_room_capacity INT;
    DECLARE v_students INT DEFAULT 0;
    DECLARE v_conflicts INT DEFAULT 0;
    DECLARE v_lock BIGINT UNSIGNED;
    SELECT id INTO v_lock FROM training_groups WHERE id = NEW.training_group_id FOR UPDATE;
    SELECT start_date, end_date, capacity INTO v_start, v_end, v_group_capacity FROM training_groups WHERE id = NEW.training_group_id;
    IF DATE(NEW.starts_at) < v_start OR DATE(NEW.ends_at) > v_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Session must fall within its group dates';
    END IF;
    SELECT id INTO v_lock FROM trainers WHERE id = NEW.trainer_id FOR UPDATE;
    SELECT id INTO v_lock FROM classrooms WHERE id = NEW.classroom_id FOR UPDATE;
    SELECT capacity INTO v_room_capacity FROM classrooms WHERE id = NEW.classroom_id;
    SELECT COUNT(*) INTO v_students FROM enrollments WHERE training_group_id = NEW.training_group_id AND status IN ('pending', 'active');
    IF v_students > v_group_capacity OR v_students > v_room_capacity THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Group enrollment exceeds group or classroom capacity';
    END IF;
    IF NEW.status <> 'cancelled' THEN
        SELECT COUNT(*) INTO v_conflicts FROM training_sessions s
          WHERE s.id <> OLD.id AND s.status <> 'cancelled'
            AND (s.trainer_id = NEW.trainer_id OR s.classroom_id = NEW.classroom_id)
            AND s.starts_at < NEW.ends_at AND s.ends_at > NEW.starts_at;
        IF v_conflicts > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Trainer or classroom schedule conflict';
        END IF;
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_agreement_bi_guard BEFORE INSERT ON trainer_compensation_agreements FOR EACH ROW
BEGIN
    DECLARE v_lock BIGINT UNSIGNED;
    DECLARE v_overlap INT DEFAULT 0;
    SELECT id INTO v_lock FROM trainers WHERE id = NEW.trainer_id FOR UPDATE;
    SELECT COUNT(*) INTO v_overlap FROM trainer_compensation_agreements a
      WHERE a.trainer_id = NEW.trainer_id
        AND COALESCE(a.effective_to, '9999-12-31') > NEW.effective_from
        AND COALESCE(NEW.effective_to, '9999-12-31') > a.effective_from;
    IF v_overlap > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Trainer compensation agreement periods cannot overlap';
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_agreement_bu_guard BEFORE UPDATE ON trainer_compensation_agreements FOR EACH ROW
BEGIN
    DECLARE v_overlap INT DEFAULT 0;
    IF NEW.trainer_id <> OLD.trainer_id OR NEW.method <> OLD.method
       OR NOT (NEW.hourly_rate <=> OLD.hourly_rate)
       OR NOT (NEW.per_student_rate <=> OLD.per_student_rate)
       OR NOT (NEW.per_session_rate <=> OLD.per_session_rate)
       OR NOT (NEW.student_count_basis <=> OLD.student_count_basis)
       OR NEW.currency_code <> OLD.currency_code OR NEW.effective_from <> OLD.effective_from THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Agreement terms are immutable; create a new effective period';
    END IF;
    SELECT COUNT(*) INTO v_overlap FROM trainer_compensation_agreements a
      WHERE a.trainer_id = NEW.trainer_id AND a.id <> OLD.id
        AND COALESCE(a.effective_to, '9999-12-31') > NEW.effective_from
        AND COALESCE(NEW.effective_to, '9999-12-31') > a.effective_from;
    IF v_overlap > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Trainer compensation agreement periods cannot overlap';
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_compensation_bi_guard BEFORE INSERT ON trainer_compensations FOR EACH ROW
BEGIN
    DECLARE v_status VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_session_trainer BIGINT UNSIGNED;
    DECLARE v_group_trainer BIGINT UNSIGNED;
    DECLARE v_session_minutes INT UNSIGNED;
    DECLARE v_group_id BIGINT UNSIGNED;
    DECLARE v_session_date DATE;
    DECLARE v_agreement_trainer BIGINT UNSIGNED;
    DECLARE v_method VARCHAR(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_hourly DECIMAL(12,2);
    DECLARE v_student DECIMAL(12,2);
    DECLARE v_session DECIMAL(12,2);
    DECLARE v_basis VARCHAR(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_currency CHAR(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_from DATE;
    DECLARE v_to DATE;
    SELECT status, trainer_id, training_group_id, actual_minutes, DATE(starts_at)
      INTO v_status, v_session_trainer, v_group_id, v_session_minutes, v_session_date
      FROM training_sessions WHERE id = NEW.training_session_id FOR UPDATE;
    SELECT trainer_id INTO v_group_trainer FROM training_groups WHERE id = v_group_id;
    IF v_status <> 'completed' OR v_session_trainer <> NEW.trainer_id
       OR v_group_trainer <> NEW.trainer_id OR NOT (v_session_minutes <=> NEW.actual_minutes) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Compensation requires its completed session trainer';
    END IF;
    SELECT trainer_id, method, hourly_rate, per_student_rate, per_session_rate, student_count_basis,
           currency_code, effective_from, effective_to
      INTO v_agreement_trainer, v_method, v_hourly, v_student, v_session, v_basis, v_currency, v_from, v_to
      FROM trainer_compensation_agreements WHERE id = NEW.agreement_id;
    IF v_agreement_trainer <> NEW.trainer_id OR v_session_date < v_from OR (v_to IS NOT NULL AND v_session_date >= v_to)
       OR v_method <> NEW.method OR NOT (v_hourly <=> NEW.hourly_rate)
       OR NOT (v_student <=> NEW.per_student_rate) OR NOT (v_session <=> NEW.per_session_rate)
       OR NOT (v_basis <=> NEW.student_count_basis) OR v_currency <> NEW.currency_code THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Compensation snapshots must match the agreement effective on the session date';
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_compensation_bu_guard BEFORE UPDATE ON trainer_compensations FOR EACH ROW
BEGIN
    IF NEW.training_session_id <> OLD.training_session_id OR NEW.trainer_id <> OLD.trainer_id
       OR NEW.agreement_id <> OLD.agreement_id OR NEW.method <> OLD.method
       OR NOT (NEW.actual_minutes <=> OLD.actual_minutes) OR NOT (NEW.student_count <=> OLD.student_count)
       OR NOT (NEW.student_count_basis <=> OLD.student_count_basis)
       OR NOT (NEW.hourly_rate <=> OLD.hourly_rate) OR NOT (NEW.per_student_rate <=> OLD.per_student_rate)
       OR NOT (NEW.per_session_rate <=> OLD.per_session_rate) OR NEW.earned_amount <> OLD.earned_amount
       OR NEW.currency_code <> OLD.currency_code OR NEW.calculated_at <> OLD.calculated_at
       OR NOT ((OLD.status = 'calculated' AND NEW.status IN ('calculated', 'approved')) OR (OLD.status = NEW.status)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Calculated compensation snapshots are immutable';
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_adjustment_bi_guard BEFORE INSERT ON trainer_compensation_adjustments FOR EACH ROW
BEGIN
    DECLARE v_earned DECIMAL(12,2);
    DECLARE v_adjustments DECIMAL(14,2) DEFAULT 0;
    DECLARE v_allocated DECIMAL(14,2) DEFAULT 0;
    DECLARE v_lock BIGINT UNSIGNED;
    SELECT id INTO v_lock FROM trainer_compensations WHERE id = NEW.trainer_compensation_id FOR UPDATE;
    SELECT earned_amount INTO v_earned FROM trainer_compensations WHERE id = NEW.trainer_compensation_id;
    SELECT COALESCE(SUM(amount), 0) INTO v_adjustments FROM trainer_compensation_adjustments WHERE trainer_compensation_id = NEW.trainer_compensation_id;
    SELECT COALESCE(SUM(CASE WHEN operation = 'apply' THEN amount ELSE -amount END), 0)
      INTO v_allocated FROM trainer_payment_allocations WHERE trainer_compensation_id = NEW.trainer_compensation_id;
    IF v_earned + v_adjustments + NEW.amount < v_allocated THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Adjustment would make payable compensation negative';
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_adjustment_bu_immutable BEFORE UPDATE ON trainer_compensation_adjustments FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Compensation adjustments are append-only'
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_adjustment_bd_immutable BEFORE DELETE ON trainer_compensation_adjustments FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Compensation adjustments are append-only'
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_payment_reversal_bi_guard BEFORE INSERT ON payment_reversals FOR EACH ROW
BEGIN
    DECLARE v_payment DECIMAL(12,2);
    DECLARE v_reversed DECIMAL(14,2) DEFAULT 0;
    DECLARE v_lock BIGINT UNSIGNED;
    SELECT id INTO v_lock FROM payments WHERE id = NEW.payment_id FOR UPDATE;
    SELECT amount INTO v_payment FROM payments WHERE id = NEW.payment_id;
    SELECT COALESCE(SUM(amount), 0) INTO v_reversed FROM payment_reversals WHERE payment_id = NEW.payment_id;
    IF v_reversed + NEW.amount > v_payment THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cumulative reversals cannot exceed original payment';
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_payment_reversal_bu_immutable BEFORE UPDATE ON payment_reversals FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment reversals are append-only'
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_payment_reversal_bd_immutable BEFORE DELETE ON payment_reversals FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment reversals are append-only'
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_payment_bu_immutable BEFORE UPDATE ON payments FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Confirmed payments are append-only'
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_payment_bd_immutable BEFORE DELETE ON payments FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Confirmed payments are append-only'
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_trainer_payment_bu_immutable BEFORE UPDATE ON trainer_payments FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Trainer payments are append-only'
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_trainer_payment_bd_immutable BEFORE DELETE ON trainer_payments FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Trainer payments are append-only'
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_allocation_bi_guard BEFORE INSERT ON trainer_payment_allocations FOR EACH ROW
BEGIN
    DECLARE v_payment_amount DECIMAL(12,2);
    DECLARE v_payment_kind VARCHAR(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_comp_status VARCHAR(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_earned DECIMAL(12,2);
    DECLARE v_adjustments DECIMAL(14,2) DEFAULT 0;
    DECLARE v_paid_allocations DECIMAL(14,2) DEFAULT 0;
    DECLARE v_payment_allocations DECIMAL(14,2) DEFAULT 0;
    DECLARE v_lock BIGINT UNSIGNED;
    SELECT id INTO v_lock FROM trainer_payments WHERE id = NEW.trainer_payment_id FOR UPDATE;
    SELECT amount, kind INTO v_payment_amount, v_payment_kind FROM trainer_payments WHERE id = NEW.trainer_payment_id;
    SELECT id INTO v_lock FROM trainer_compensations WHERE id = NEW.trainer_compensation_id FOR UPDATE;
    SELECT status, earned_amount INTO v_comp_status, v_earned FROM trainer_compensations WHERE id = NEW.trainer_compensation_id;
    IF NEW.operation = 'apply' THEN
        IF v_comp_status <> 'approved' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocations may only apply to approved compensation';
        END IF;
        SELECT COALESCE(SUM(amount), 0) INTO v_adjustments FROM trainer_compensation_adjustments WHERE trainer_compensation_id = NEW.trainer_compensation_id;
        SELECT COALESCE(SUM(CASE WHEN operation = 'apply' THEN amount ELSE -amount END), 0)
          INTO v_paid_allocations FROM trainer_payment_allocations WHERE trainer_compensation_id = NEW.trainer_compensation_id;
        SELECT COALESCE(SUM(CASE WHEN operation = 'apply' THEN amount ELSE -amount END), 0)
          INTO v_payment_allocations FROM trainer_payment_allocations WHERE trainer_payment_id = NEW.trainer_payment_id;
        IF v_paid_allocations + NEW.amount > v_earned + v_adjustments THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation exceeds trainer remaining approved compensation';
        END IF;
        IF v_payment_allocations + NEW.amount > v_payment_amount THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Allocation exceeds unallocated payment amount';
        END IF;
        IF v_payment_kind = 'compensation' AND v_payment_allocations + NEW.amount > v_payment_amount THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Compensation payment cannot be over-allocated';
        END IF;
    ELSE
        IF NEW.reverses_allocation_id IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Released allocation must reference an applied allocation';
        END IF;
        IF NOT EXISTS (
            SELECT 1 FROM trainer_payment_allocations a
            WHERE a.id = NEW.reverses_allocation_id AND a.operation = 'apply'
              AND a.trainer_payment_id = NEW.trainer_payment_id
              AND a.trainer_compensation_id = NEW.trainer_compensation_id
              AND a.trainer_id = NEW.trainer_id AND a.currency_code = NEW.currency_code
              AND a.amount = NEW.amount
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Release must exactly reverse a matching applied allocation';
        END IF;
    END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_allocation_bu_immutable BEFORE UPDATE ON trainer_payment_allocations FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment allocations are append-only'
SQL,
            <<<'SQL'
CREATE TRIGGER tcms_allocation_bd_immutable BEFORE DELETE ON trainer_payment_allocations FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment allocations are append-only'
SQL,
        ];
    }
};
