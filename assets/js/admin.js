jQuery(document).ready(function($) {
    
    // --- EXPORT LOGIC ---
    $('#fwp-start-export').on('click', function() {
        $(this).prop('disabled', true);
        $('#fwp-export-progress').show();
        $('.fwp-progress-fill').css('width', '5%');
        
        processExportStep('init', {});
    });

    function processExportStep(step, data) {
        $.post(fwpData.ajaxUrl, {
            action: 'fwp_export_step',
            nonce: fwpData.nonce,
            step: step,
            data: JSON.stringify(data)
        }, function(response) {
            if (response.success) {
                var res = response.data;
                $('.fwp-progress-fill').css('width', res.percent + '%');
                $('.fwp-progress-text').text(res.message);
                
                if (res.next_step && res.next_step !== 'done') {
                    // Update data for next step
                    // Identify what data needs to be passed back
                    var nextData = res; 
                    // Remove message and percent to save bandwidth? Not critical.
                    processExportStep(res.next_step, nextData);
                } else if (res.download_url) {
                    $('#fwp-export-result').show();
                    $('#fwp-download-link').attr('href', res.download_url);
                    $('.fwp-progress-text').text(fwpData.strings.complete);
                }
            } else {
                alert(response.data.message || fwpData.strings.error);
                $('#fwp-start-export').prop('disabled', false);
            }
        }).fail(function() {
            // Retry on failure?
            alert(fwpData.strings.error);
            $('#fwp-start-export').prop('disabled', false);
        });
    }

    // --- IMPORT LOGIC ---
    var dropZone = $('#fwp-drop-zone');
    var fileInput = $('#fwp-import-file');
    
    dropZone.on('click', function() {
        fileInput.click();
    });

    dropZone.on('dragover', function(e) {
        e.preventDefault();
        dropZone.css('border-color', '#2271b1');
    });

    dropZone.on('dragleave', function(e) {
        e.preventDefault();
        dropZone.css('border-color', '#b5bfc9');
    });

    dropZone.on('drop', function(e) {
        e.preventDefault();
        dropZone.css('border-color', '#b5bfc9');
        var files = e.originalEvent.dataTransfer.files;
        if (files.length > 0) {
            startUpload(files[0]);
        }
    });

    fileInput.on('change', function() {
        if (this.files.length > 0) {
            startUpload(this.files[0]);
        }
    });

    function startUpload(file) {
        $('#fwp-import-progress').show();
        $('.fwp-progress-text').text(fwpData.strings.uploading);
        
        var chunkSize = 1 * 1024 * 1024; // 1MB chunks
        var totalChunks = Math.ceil(file.size / chunkSize);
        var chunkIndex = 0;
        
        uploadChunk(file, chunkIndex, totalChunks, chunkSize);
    }

    function uploadChunk(file, index, total, chunkSize) {
        var start = index * chunkSize;
        var end = Math.min(start + chunkSize, file.size);
        var chunk = file.slice(start, end);
        
        var formData = new FormData();
        formData.append('action', 'fwp_import_chunk');
        formData.append('nonce', fwpData.nonce);
        formData.append('file_name', file.name);
        formData.append('chunk_index', index);
        formData.append('chunk', chunk);

        $.ajax({
            url: fwpData.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    index++;
                    var percent = Math.round((index / total) * 50); // Upload is 50% of the process
                    $('.fwp-progress-fill').css('width', percent + '%');
                    $('.fwp-progress-text').text('Uploading: ' + percent * 2 + '%');

                    if (index < total) {
                        uploadChunk(file, index, total, chunkSize);
                    } else {
                        // Upload complete, start processing
                        processImportStep('init', { file_name: file.name });
                    }
                } else {
                    alert(response.data.message);
                }
            },
            error: function() {
                alert(fwpData.strings.error);
            }
        });
    }

    function processImportStep(step, data) {
        $.post(fwpData.ajaxUrl, {
            action: 'fwp_import_process',
            nonce: fwpData.nonce,
            step: step,
            file_name: data.file_name,
            data: JSON.stringify(data)
        }, function(response) {
            if (response.success) {
                var res = response.data;
                // res.percent is from 0-100 relative to process logic
                // But we are in "Processing Phase" which is the second half (50-100%) of total time visually?
                // The PHP sends percent from 0-100 for the process part. 
                // Let's just use what PHP sends.
                
                $('.fwp-progress-fill').css('width', res.percent + '%');
                $('.fwp-progress-text').text(res.message);
                
                if (res.next_step && res.next_step !== 'done') {
                    processImportStep(res.next_step, res);
                } else {
                    alert('Import Successful!');
                    location.reload();
                }
            } else {
                alert(response.data.message);
            }
        });
    }

});
