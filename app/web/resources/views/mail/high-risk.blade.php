Dear {{ $recipient->name }},

{{ $enrollment->student->user->name }} ({{ $enrollment->student->student_code }}) is now high risk in {{ $enrollment->course->label() }}.

Open the student's page to see the reasons and the suggested actions:
{{ route('students.show', $enrollment->student) }}

This message was sent by the Student Performance Prediction and Recommendation System.
