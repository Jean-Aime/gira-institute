-- An enrolment that already holds course access is active, whatever its stored
-- status says. Older rows (and manual access grants made before 013) can pair
-- access_granted = 1 with status 'pending', which reads as contradictory in the
-- student portal. Idempotent: only inconsistent rows change.
UPDATE `enrollments`
   SET `status` = 'active'
 WHERE `access_granted` = 1 AND `status` = 'pending';
