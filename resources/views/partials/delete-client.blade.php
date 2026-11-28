<div class="modal modal-blur fade" id="del-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="del-form" class="modal-content">
            @csrf @method('DELETE')
            <div class="modal-header"><h5 class="modal-title text-danger">Client delete</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <p><b id="del-name"></b> ke delete korte jachcho. Tar bill, SMS history muche jabe ar RADIUS login bondho hobe.</p>
                <div class="alert alert-warning small">Payment kora thakle delete hobe na (hisab thik rakhar jonno). Tokhon <b>Left</b> kore rakho. Shudhu <b>test client</b> hole niche tick koro.</div>
                <label class="form-check mb-2"><input type="checkbox" name="force" value="1" class="form-check-input" id="del-force"><span class="form-check-label">Payment/hisab shoho muche felo (shudhu test client er jonno)</span></label>
                <div id="del-confirm" class="d-none"><label class="form-label">Confirm: PPPoE ID likho <b id="del-user"></b></label><input name="confirm" id="del-confirm-input" class="form-control" autocomplete="off"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Delete client</button></div>
        </form>
    </div>
</div>
<script>
(function () {
    var m = document.getElementById('del-modal');
    if (!m) return;
    var force = document.getElementById('del-force'), wrap = document.getElementById('del-confirm'), inp = document.getElementById('del-confirm-input');
    force.addEventListener('change', function () { wrap.classList.toggle('d-none', !force.checked); if (!force.checked) inp.value = ''; });
    m.addEventListener('show.bs.modal', function (e) {
        var b = e.relatedTarget; if (!b) return;
        document.getElementById('del-form').action = b.getAttribute('data-action');
        document.getElementById('del-name').textContent = b.getAttribute('data-name');
        document.getElementById('del-user').textContent = b.getAttribute('data-user');
        force.checked = false; wrap.classList.add('d-none'); inp.value = '';
    });
})();
</script>
