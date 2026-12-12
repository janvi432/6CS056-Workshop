@extends('layouts.app')
@section('title', 'Courses')
@section('content')
    <h1>Courses</h1>

    <a href="{{ route('courses.create') }}">Create Course</a>

    {{-- Course Search --}}
    <div class="form-group">
        <label for="course-search">Search Courses</label>

        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
        >
    </div>

    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->duration }}</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Active' : 'Inactive' }}</td>

                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>

                        <form
                            action="{{ route('courses.destroy', $course) }}"
                            method="POST"
                            style="display:inline"
                        >
                            @csrf
                            @method('DELETE')

                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Course Search JavaScript --}}
    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');

        let courseController = null;

        async function searchCourses(search) {

            // Cancel the previous request
            if (courseController) {
                courseController.abort();
            }

            // Create a new controller
            courseController = new AbortController();

            const params = new URLSearchParams({
                search: search
            });

            try {
                const response = await fetch(
                    `{{ route('courses.search') }}?${params}`,
                    {
                        signal: courseController.signal
                    }
                );

                // Check whether the response was successful
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }

                const courses = await response.json();

                courseResults.innerHTML = courses.length
                    ? courses.map(course => buildTableRow(course)).join('')
                    : '<tr><td colspan="7">No courses found.</td></tr>';

            } catch (error) {

                // Handle cancelled requests
                if (error.name === 'AbortError') {
                    console.log('Search request was cancelled.');
                    return;
                }

                // Handle other errors
                console.error('Error fetching courses:', error);

                courseResults.innerHTML =
                    '<tr><td colspan="7">Unable to load courses. Please try again.</td></tr>';
            }
        }

        function buildTableRow(course) {
            return `
                <tr>
                    <td>${course.id}</td>
                    <td>${escapeHtml(course.name)}</td>
                    <td>${escapeHtml(course.duration ?? '')}</td>
                    <td>${Number(course.fee).toFixed(2)}</td>
                    <td>${escapeHtml(course.difficulty ?? '')}</td>
                    <td>${course.is_active ? 'Active' : 'Inactive'}</td>
                    <td>
                        <a href="/courses/${course.id}">View</a>
                        <a href="/courses/${course.id}/edit">Edit</a>

                        <form
                            action="/courses/${course.id}"
                            method="POST"
                            style="display:inline"
                        >
                            @csrf
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }

        function escapeHtml(value) {
            return String(value).replace(/[&<>"']/g, function (character) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[character];
            });
        }

        // Debounce the search input
        let searchTimeout;

        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);

            searchTimeout = setTimeout(() => {
                searchCourses(this.value);
            }, 500);
        });
    </script>
@endsection
