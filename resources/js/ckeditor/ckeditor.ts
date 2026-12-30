import type { HeadingOption } from 'ckeditor5';
import {
    Alignment,
    Autoformat,
    BlockQuote,
    Bold,
    ClassicEditor as ClassicEditorBase,
    Code,
    CodeBlock,
    Essentials,
    FindAndReplace,
    Font,
    Heading,
    HeadingButtonsUI,
    Image,
    ImageCaption,
    ImageInsert,
    ImageResize,
    ImageStyle,
    ImageToolbar,
    ImageUpload,
    Indent,
    IndentBlock,
    Italic,
    Link,
    List,
    MediaEmbed,
    Paragraph,
    ParagraphButtonUI,
    PasteFromOffice,
    PictureEditing,
    SimpleUploadAdapter,
    Strikethrough,
    Table,
    TableToolbar,
    TextTransformation,
    Underline,
    Undo,
    WordCount,
} from 'ckeditor5';

import coreTranslations from 'ckeditor5/translations/zh.js';

import 'ckeditor5/ckeditor5-editor.css';
// Override the default styles.
// import './custom.css';
import { languageSettings } from '../config.js';

class ClassicEditor extends ClassicEditorBase {}

ClassicEditor.builtinPlugins = [
    Alignment,
    Autoformat,
    BlockQuote,
    Bold,
    Code,
    CodeBlock,
    Essentials,
    FindAndReplace,
    Font,
    Heading,
    HeadingButtonsUI,
    Image,
    ImageCaption,
    ImageInsert,
    ImageResize,
    ImageStyle,
    ImageToolbar,
    ImageUpload,
    Indent,
    IndentBlock,
    Italic,
    Link,
    List,
    MediaEmbed,
    Paragraph,
    ParagraphButtonUI,
    PasteFromOffice,
    PictureEditing,
    SimpleUploadAdapter,
    Strikethrough,
    Table,
    TableToolbar,
    TextTransformation,
    Underline,
    Undo,
    WordCount,
];

ClassicEditor.defaultConfig = {
    toolbar: {
        items: [
            'paragraph',
            'heading2',
            'heading3',
            '|',
            'fontSize',
            'bold',
            'italic',
            'underline',
            'strikethrough',
            'link',
            'code',
            '|',
            'bulletedList',
            'numberedList',
            '|',
            'alignment',
            '|',
            'indent',
            'outdent',
            '-',
            'blockQuote',
            'codeBlock',
            '|',
            'insertTable',
            'imageInsert',
            'mediaEmbed',
            '|',
            'undo',
            'redo',
            '|',
            'findAndReplace',
        ],
        shouldNotGroupWhenFull: true,
    },
    heading: {
        options: [
            {
                model: 'paragraph',
                title: 'Paragraph',
                class: 'ck-heading_paragraph',
            },
            {
                model: 'heading2',
                view: 'h2',
                title: 'Heading 2',
                class: 'ck-heading_heading2',
            },
            {
                model: 'heading3',
                view: 'h3',
                title: 'Heading 3',
                class: 'ck-heading_heading3',
            },
        ] as HeadingOption[],
    },
    fontSize: {
        options: ['tiny', 'default', 'big'],
    },
    link: {
        addTargetToExternalLinks: true,
    },
    image: {
        resizeOptions: [
            {
                name: 'resizeImage:original',
                value: null,
                icon: 'original',
            },
            {
                name: 'resizeImage:50',
                value: '50',
                icon: 'medium',
            },
            {
                name: 'resizeImage:75',
                value: '75',
                icon: 'large',
            },
        ],
        toolbar: ['toggleImageCaption', 'imageTextAlternative', 'resizeImage'],
    },
    table: {
        contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells'],
    },
    codeBlock: {
        languages: Object.keys(languageSettings).map((key) => ({
            language: key,
            label: languageSettings[key].label,
        })),
        indentSequence: '    ',
    },
    translations: [coreTranslations],
    language: 'zh',
};

export async function createClassicEditor(
    element: HTMLElement,
    initialData: string,
    imageUploadUrl: string,
    csrfToken: string,
    onCharacterCount?: (characters: number) => void,
): Promise<ClassicEditor> {
    return ClassicEditor.create({
        attachTo: element,
        licenseKey: 'GPL',
        root: {
            initialData: initialData,
            placeholder: '分享使自己成長～',
            label: 'Main content',
        },
        wordCount: {
            onUpdate: (stats) => {
                onCharacterCount?.(stats.characters);
            },
        },
        simpleUpload: {
            // The URL that the images are uploaded to.
            uploadUrl: imageUploadUrl,

            // Enable the XMLHttpRequest.withCredentials property.
            withCredentials: true,

            // laravel sanctum needs csrf token to authenticate
            headers: {
                'X-CSRF-TOKEN': csrfToken,
            },
        },
    });
}
