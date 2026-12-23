'use strict';
(() => {
  const body = document.querySelector('[data-article-body]');
  if (!body) return;
  // Without the editor the textarea still submits the article as HTML.
  if (window.tinymce) {
    window.tinymce.init({
      target: body,
      license_key: 'gpl',
      base_url: '/assets/vendor/tinymce',
      suffix: '.min',
      height: 520,
      menubar: false,
      branding: false,
      promotion: false,
      plugins: 'autolink link lists table code',
      toolbar: 'undo redo | blocks | bold italic underline strikethrough | bullist numlist blockquote | alignleft aligncenter alignright | link table hr | removeformat code',
      toolbar_mode: 'wrap',
      block_formats: 'Paragraph=p; Heading=h2; Subheading=h3; Small heading=h4',
      invalid_elements: 'img,iframe,script,style,object,embed,video,audio,form,input',
      link_default_protocol: 'https',
      convert_urls: false,
      setup: editor => editor.on('change input undo redo', () => editor.save())
    });
  }
  const rows = document.querySelector('[data-faq-rows]'), add = document.querySelector('[data-add-faq]');
  let next = rows.children.length;
  function refresh() {
    rows.querySelectorAll('[data-remove-faq]').forEach(btn => btn.hidden = false);
    add.hidden = false; add.disabled = rows.children.length >= 12;
  }
  add.addEventListener('click', () => {
    if (rows.children.length >= 12) return;
    const fragment = document.querySelector('#faq-row-template').content.cloneNode(true);
    fragment.querySelectorAll('[data-faq-key]').forEach(input => input.name = `faqs[${next}][${input.dataset.faqKey}]`);
    next++; rows.append(fragment); refresh(); rows.lastElementChild.querySelector('input').focus();
  });
  rows.addEventListener('click', e => {
    const remove = e.target.closest('[data-remove-faq]');
    if (remove) { remove.closest('[data-faq-row]').remove(); refresh(); add.focus(); }
  });
  refresh();
})();
