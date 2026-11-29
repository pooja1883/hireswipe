<?php
/**
 * Core PHP Validation Helpers & Predefined Dropdown Option Lists
 */

function hs_country_codes(): array {
    return ['+91', '+1', '+44', '+65', '+971'];
}

function hs_industry_options(): array {
    return [
        'Information Technology',
        'Software & Web Development',
        'Design & Creative',
        'Finance & Banking',
        'Analytics & Data Science',
        'Marketing & Advertising',
        'Sales & Business Development',
        'Human Resources',
        'Operations & Supply Chain',
        'Engineering & Manufacturing',
        'Healthcare & Pharma',
        'Education & EdTech',
        'Retail & E-Commerce',
        'Media & Entertainment',
        'Other',
    ];
}

function hs_job_category_options(): array {
    return [
        'Software Development',
        'Frontend Engineering',
        'Backend Engineering',
        'Full-Stack Development',
        'UI/UX Design',
        'Data & Analytics',
        'DevOps & Cloud',
        'QA & Testing',
        'Product Management',
        'Digital Marketing',
        'Sales & Growth',
        'Human Resources',
        'Finance & Accounting',
        'Operations',
        'Other',
    ];
}

function hs_employment_types(): array {
    return ['Full Time', 'Part Time', 'Internship', 'Contract'];
}

function hs_workplace_options(): array {
    return ['Hybrid', 'Remote', 'On-site'];
}

function hs_experience_options(): array {
    return ['Fresher', '0–1 Years', '1–3 Years', '3–5 Years', '5+ Years'];
}

function hs_qualification_options(): array {
    return ['10th', '12th', 'Diploma', 'BCA / B.Sc IT', 'B.Tech / B.E.', 'B.Des', 'B.Com / BBA', 'Undergraduate', 'Graduate', 'MCA / M.Sc IT', 'M.Tech', 'MBA', 'Postgraduate', 'Other'];
}

function hs_location_options(): array {
    return [
        'Ahmedabad, Gujarat',
        'Surat, Gujarat',
        'Vadodara, Gujarat',
        'Rajkot, Gujarat',
        'Bengaluru, Karnataka',
        'Mumbai, Maharashtra',
        'Pune, Maharashtra',
        'Hyderabad, Telangana',
        'Chennai, Tamil Nadu',
        'Delhi NCR',
        'Gurugram, Haryana',
        'Noida, Uttar Pradesh',
        'Kolkata, West Bengal',
        'Jaipur, Rajasthan',
        'Indore, Madhya Pradesh',
        'Kochi, Kerala',
        'Chandigarh',
        'Remote',
    ];
}

function hs_skill_options(): array {
    return [
        'PHP', 'MySQL', 'JavaScript', 'TypeScript', 'HTML5', 'CSS3',
        'React', 'Node.js', 'Python', 'Java', 'SQL', 'REST API',
        'Git', 'AWS', 'Docker', 'Figma', 'Prototyping', 'Design Systems',
        'Power BI', 'SEO', 'Analytics', 'Testing',
    ];
}

function hs_interview_type_options(): array {
    return ['Video call', 'Phone', 'In-person', 'Technical Assessment', 'HR Discussion'];
}

function hs_interview_status_options(): array {
    return ['Scheduled', 'Live', 'Completed', 'Rescheduled', 'Cancelled'];
}

function hs_select_options_with_saved(array $options, string $saved = ''): array {
    $saved = trim($saved);
    if ($saved !== '' && !in_array($saved, $options, true)) {
        array_unshift($options, $saved);
    }
    return $options;
}

function hs_val_email(string $value, bool $required = true): string {
    $v = trim($value);
    if ($v === '') return $required ? 'Email address is required.' : '';
    return !filter_var($v, FILTER_VALIDATE_EMAIL) ? 'Enter a valid email address.' : '';
}

function hs_val_indian_mobile(string $value, bool $required = true): string {
    $raw = preg_replace('/\D+/', '', trim($value));
    if (strlen($raw) === 12 && str_starts_with($raw, '91')) $raw = substr($raw, 2);
    if ($raw === '') return $required ? 'Mobile number is required.' : '';
    return preg_match('/^[6-9]\d{9}$/', $raw) ? '' : 'Enter a valid 10-digit Indian mobile number starting with 6–9.';
}

function hs_validate_new_job(array $post): array {
    $skillsRaw = $post['required_skills'] ?? '';
    $skillsStr = is_array($skillsRaw)
        ? implode(', ', array_filter(array_map('trim', $skillsRaw)))
        : trim((string)$skillsRaw);

    $data = [
        'job_title'            => trim((string)($post['job_title'] ?? '')),
        'job_category'         => trim((string)($post['job_category'] ?? 'Software Development')),
        'company_name'         => trim((string)($post['company_name'] ?? '')),
        'job_description'      => trim((string)($post['job_description'] ?? '')),
        'job_location'         => trim((string)($post['job_location'] ?? '')),
        'employment_type'      => trim((string)($post['employment_type'] ?? '')),
        'workplace'            => trim((string)($post['workplace'] ?? 'Hybrid')),
        'experience'           => trim((string)($post['experience'] ?? '')),
        'salary'               => trim((string)($post['salary'] ?? '')),
        'required_skills'      => $skillsStr,
        'qualification'        => trim((string)($post['qualification'] ?? '')),
        'vacancies'            => trim((string)($post['vacancies'] ?? '')),
        'application_deadline' => trim((string)($post['application_deadline'] ?? '')),
    ];

    $errors = [];
    if ($data['job_title'] === '') $errors['job_title'] = 'Job title is required.';
    elseif (mb_strlen($data['job_title']) < 2) $errors['job_title'] = 'Job title must be at least 2 characters.';

    if ($data['job_category'] === '' || !in_array($data['job_category'], hs_job_category_options(), true)) {
        $errors['job_category'] = 'Please select a valid job category.';
    }
    if ($data['company_name'] === '') $errors['company_name'] = 'Company name is required.';
    if ($data['job_description'] === '') $errors['job_description'] = 'Job description is required.';
    elseif (mb_strlen($data['job_description']) < 15) $errors['job_description'] = 'Please enter at least 15 characters describing the role.';

    if ($data['job_location'] === '' || !in_array($data['job_location'], hs_location_options(), true)) {
        $errors['job_location'] = 'Please select a valid job location.';
    }
    if ($data['employment_type'] === '' || !in_array($data['employment_type'], hs_employment_types(), true)) {
        $errors['employment_type'] = 'Please select a valid employment type.';
    }
    if ($data['workplace'] === '' || !in_array($data['workplace'], hs_workplace_options(), true)) {
        $errors['workplace'] = 'Please select a valid work mode.';
    }
    if ($data['experience'] === '' || !in_array($data['experience'], hs_experience_options(), true)) {
        $errors['experience'] = 'Please select valid experience required.';
    }
    if ($data['salary'] === '') $errors['salary'] = 'Salary is required.';
    elseif (!is_numeric($data['salary']) || (float)$data['salary'] <= 0) $errors['salary'] = 'Salary must be a positive number (e.g. 8 or 12.5 LPA).';

    if ($data['required_skills'] === '') $errors['required_skills'] = 'Required skills are required.';
    if ($data['qualification'] === '' || !in_array($data['qualification'], hs_qualification_options(), true)) {
        $errors['qualification'] = 'Please select a valid qualification.';
    }
    if ($data['vacancies'] === '' || !ctype_digit($data['vacancies']) || (int)$data['vacancies'] < 1) {
        $errors['vacancies'] = 'Number of vacancies must be a positive whole number (at least 1).';
    } else {
        $data['vacancies'] = (int)$data['vacancies'];
    }
    if ($data['application_deadline'] === '') {
        $errors['application_deadline'] = 'Application deadline is required.';
    } else {
        $dt = DateTime::createFromFormat('Y-m-d', $data['application_deadline']);
        if (!$dt || $dt->format('Y-m-d') !== $data['application_deadline']) {
            $errors['application_deadline'] = 'Please enter a valid date.';
        } elseif ($data['application_deadline'] < date('Y-m-d')) {
            $errors['application_deadline'] = 'Application deadline must be today or a future date.';
        }
    }
    return [$data, $errors];
}
