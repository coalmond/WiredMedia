(function($){
    $(document).ready(function(){
        const input = $('#qc_input');
        const button = $('#qc_submit');
        const counter = $('#qc_counter');

        input.on('input', function(){
            const len = $(this).val().length;
            counter.text(len + ' / 255');
            button.prop('disabled', len < 3);
        });
    });
})(jQuery);