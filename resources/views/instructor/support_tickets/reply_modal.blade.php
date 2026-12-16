<form id="replyForm">
@csrf
<input type="hidden" name="ticket_id" value="{{ $ticket->id }}">

<textarea name="message" class="form-control mb-2" placeholder="Reply"></textarea>

<button class="btn btn-primary w-100">Send Reply</button>
</form>

<script>
$('#replyForm').submit(function(e){
    e.preventDefault();
    $.post("{{ route('admin.ticket.reply') }}", $(this).serialize(), function(){
        alert('Reply Sent');
        location.reload();
    });
});
</script>
