@extends('layouts.app')

@section('title', 'Students')

@section('content')
    <h1>Students</h1>

    <a href="{{ route('students.create') }}">Create Student</a>

    {{-- Student Search --}}
    <div class="form-group">
        <label for="student-search">Search Students</label>

        <input
            type="search"
            id="student-search"
            placeholder="Search by student name..."
        >
    </div>

    {{-- Students Table --}}
    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="student-table-body">
            {{-- Students will be loaded using JavaScript --}}
        </tbody>
    </table>

    {{-- Pagination Controls --}}
    <div id="student-pagination" style="margin-top: 15px;">
        <button id="student-previous" type="button" disabled>
            Previous
        </button>

        <span id="student-page">Page 1</span>

        <button id="student-next" type="button" disabled>
            Next
        </button>
    </div>

    {{-- Student Search and Pagination JavaScript --}}
    <script>
        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;

        const studentSearch = document.querySelector('#student-search');
        const studentTableBody = document.querySelector('#student-table-body');
        const previousButton = document.querySelector('#student-previous');
        const nextButton = document.querySelector('#student-next');
        const studentPage = document.querySelector('#student-page');

        // Load students from the server
        async function loadStudents(page = 1) {

            // Cancel previous request
            if (studentController) {
                studentController.abort();
            }

            studentController = new AbortController();

            const params = new URLSearchParams({
                search: studentSearch.value,
                page: page
            });

            try {
                const response = await fetch(
                    `{{ route('students.data') }}?${params}`,
                    {
                        signal: studentController.signal
                    }
                );

                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }

                const data = await response.json();

                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;

                renderStudents(data);
                updateStudentPagination();

            } catch (error) {

                if (error.name === 'AbortError') {
                    console.log('Student request was cancelled.');
                    return;
                }

                console.error('Error loading students:', error);

                studentTableBody.innerHTML =
                    '<tr><td colspan="5">Unable to load students. Please try again.</td></tr>';
            }
        }

        // Display students in the table
        function renderStudents(data) {

            if (data.students.length === 0) {
                studentTableBody.innerHTML =
                    '<tr><td colspan="5">No students found.</td></tr>';
                return;
            }

            studentTableBody.innerHTML = data.students.map(student => `
                <tr>
                    <td>${student.id}</td>
                    <td>${escapeHtml(student.name)}</td>
                    <td>${escapeHtml(student.email)}</td>
                    <td>${escapeHtml(student.phone ?? '')}</td>
                    <td>
                        <a href="/students/${student.id}">View</a>
                        <a href="/students/${student.id}/edit">Edit</a>

                        <form
                            action="/students/${student.id}"
                            method="POST"
                            style="display:inline"
                        >
                            @csrf
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            `).join('');
        }

        // Escape HTML to protect displayed student data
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

        // Update pagination buttons and page number
        function updateStudentPagination() {
            previousButton.disabled = currentStudentPage <= 1;
            nextButton.disabled = currentStudentPage >= lastStudentPage;

            studentPage.textContent =
                `Page ${currentStudentPage} of ${lastStudentPage}`;
        }

        // Load the next page
        nextButton.addEventListener('click', function () {
            if (currentStudentPage < lastStudentPage) {
                loadStudents(currentStudentPage + 1);
            }
        });

        // Load the previous page
        previousButton.addEventListener('click', function () {
            if (currentStudentPage > 1) {
                loadStudents(currentStudentPage - 1);
            }
        });

        // Debounce student search
        let studentSearchTimeout;

        studentSearch.addEventListener('input', function () {
            clearTimeout(studentSearchTimeout);

            studentSearchTimeout = setTimeout(function () {
                loadStudents(1);
            }, 500);
        });

        // Load the first page when the page opens
        document.addEventListener('DOMContentLoaded', function () {
            loadStudents(1);
        });
    </script>
@endsection
