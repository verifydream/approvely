<!DOCTYPE html>
<html>
<head>
    <title>Approve: {{ $approval->title }}</title>
</head>
<body>
    <h1>Approval Request: {{ $approval->title }}</h1>
    <p>Approver: {{ $approver->name }}</p>
    <p>Status: <span id="status-display">{{ $approver->status }}</span></p>

    @if($approver->status === 'pending')
        <div id="actions">
            <button onclick="decide('approved')">Approve</button>
            <button onclick="decide('rejected')">Reject</button>
        </div>
    @endif

    <script>
        function decide(status) {
            fetch(`/api/approvers/{{ $approver->token }}/decide`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ status: status })
            })
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert('Error: ' + data.error);
                } else {
                    document.getElementById('status-display').innerText = data.approver.status;
                    document.getElementById('actions').style.display = 'none';
                    alert('Decision recorded successfully!');
                }
            })
            .catch(error => console.error('Error:', error));
        }
    </script>
</body>
</html>
