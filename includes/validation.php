<?php
/**
 * Core PHP Validation Helpers & Predefined Dropdown Option Lists
 */

function hs_preset_avatars(): array {
    $out = [];
    for ($i = 1; $i <= 16; $i++) {
        $out[] = 'assets/img/p' . $i . '.svg';
    }
    return $out;
}

function hs_country_codes(): array {
    return ['+91', '+1', '+44', '+65', '+971'];
}

function hs_industry_options(): array {
    return [
        'Consulting & Strategy',
        'Design & Architecture',
        'Education & Training',
        'Engineering',
        'Farming, Animal & Conservation',
        'Government & Defence',
        'Healthcare & Medical',
        'Hospitality & Tourism',
        'Human Resources & Recruitment',
        'Information & Communication Technology',
        'Insurance & Superannuation',
        'Legal',
        'Manufacturing, Transport & Logistics',
        'Marketing & Communications',
        'Mining, Resources & Energy',
        'Real Estate & Property',
        'Retail & Consumer Products',
        'Sales',
    ];
}

function hs_employer_employment_types(): array {
    return ['Full time', 'Part time', 'Internship'];
}

function hs_seeker_employment_types(): array {
    return ['Full time', 'Half time', 'Casual'];
}

function hs_job_type_options(): array {
    return ['Full time', 'Part time', 'Casual', 'Contract', 'Temporary', 'Internship', 'Volunteer', 'Other'];
}

function hs_company_pref_options(): array {
    return [
        'Dog friendly', 'Work from home', 'Remote work', 'Parental leave',
        'Upskilling', 'Learning & development', 'Flexible hours', 'Growth opportunities',
        'Travel', 'Staff discounts', 'Social events', 'Paid parking',
        'Great culture', 'Woman CEO', 'Start-up company', 'Established company',
        'Small company', 'Large company', 'Gym membership',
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
    return ['Full time', 'Part time', 'Casual', 'Contract', 'Temporary', 'Internship', 'Volunteer', 'Other'];
}

function hs_workplace_options(): array {
    return ['On-site', 'Hybrid', 'Remote'];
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
    if ($saved !== '') {
        $exists = false;
        foreach ($options as $opt) {
            if (strcasecmp($opt, $saved) === 0) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            array_unshift($options, $saved);
        }
    }
    return $options;
}

function hs_val_email(string $value, bool $required = true): string {
    $v = trim($value);
    if ($v === '') return $required ? 'Enter a valid email.' : '';
    return strlen($v)>160 || !filter_var($v, FILTER_VALIDATE_EMAIL) ? 'Enter a valid email.' : '';
}

function hs_val_indian_mobile(string $value, bool $required = true): string {
    $raw = preg_replace('/\D+/', '', trim($value));
    if (strlen($raw) === 12 && str_starts_with($raw, '91')) $raw = substr($raw, 2);
    if ($raw === '') return $required ? 'Enter a valid phone number.' : '';
    return preg_match('/^[6-9]\d{9}$/', $raw) ? '' : 'Enter a valid phone number.';
}

function hs_val_plain_text(string $value, string $fieldLabel): string {
    $v = trim($value);
    if ($v === '' || mb_strlen($v) > 255 || !preg_match('/^[A-Za-z0-9\s._]+$/', $v)) {
        return 'Enter a valid ' . $fieldLabel . '.';
    }
    return '';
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
    elseif (mb_strlen($data['job_title']) < 2 || mb_strlen($data['job_title']) > 160) $errors['job_title'] = 'Job title must be at least 2 characters.';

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
    elseif (!is_numeric($data['salary']) || (float)$data['salary'] <= 0 || (float)$data['salary'] > 7999) $errors['salary'] = 'Salary must be a positive number (e.g. 8 or 12.5 LPA).';

    if ($data['required_skills'] === '') $errors['required_skills'] = 'Required skills are required.';
    if ($data['qualification'] === '' || !in_array($data['qualification'], hs_qualification_options(), true)) {
        $errors['qualification'] = 'Please select a valid qualification.';
    }
    if ($data['vacancies'] === '' || !ctype_digit($data['vacancies']) || (int)$data['vacancies'] < 1 || (int)$data['vacancies'] > 100000) {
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
function hs_valid_date(string $value): bool {
 $d=DateTime::createFromFormat('!Y-m-d',$value);return $d&&$d->format('Y-m-d')===$value;
}
function hs_valid_web(string $url): bool {
 return filter_var($url,FILTER_VALIDATE_URL)!==false && in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true);
}
function hs_val_phone(string $cc,string $phone): string {
 if(!in_array($cc,hs_country_codes(),true))return 'Enter a valid phone number.';
 return $cc==='+91'?(preg_match('/^[6-9][0-9]{9}$/D',$phone)?'':'Enter a valid phone number.'):(preg_match('/^[0-9]{7,14}$/D',$phone)?'':'Enter a valid phone number.');
}
