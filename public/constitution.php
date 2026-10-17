<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$page = [
    'title'       => 'AMPON Constitution — Objectives, Membership & Governance',
    'description' => 'The Constitution of the Association of Meteorological Professionals of Nigeria (AMPON): name, objectives, membership categories, rights, governance structure and Board of Trustees.',
    'path'        => '/constitution',
    'crumbs'      => ['About' => '/about', 'Constitution' => '/constitution'],
];
require __DIR__ . '/includes/header.php';

echo page_hero([
    'photo'   => 'earth-from-space',
    'eyebrow' => 'Governance',
    'title'   => 'The AMPON <span class="accent">Constitution</span>',
    'lead'    => 'The rules that govern our Association — adopted on ' . ORG['adopted'] . '.',
]);

$articles = [
    'article-1'  => 'I. Name & registered office',
    'article-2'  => 'II. Objectives',
    'article-3'  => 'III. Membership',
    'article-4'  => 'IV. Governance structure',
    'article-5'  => 'V. Meetings',
    'article-6'  => 'VI. Fellowship award',
    'article-7'  => 'VII. Funds of the Association',
    'article-8'  => 'VIII. Miscellaneous',
    'article-9'  => 'IX. Amendments',
    'article-10' => 'X. Dissolution',
];
?>

<section class="section">
  <div class="container doc-layout">
    <nav class="toc" aria-label="Contents">
      <h2>Contents</h2>
      <ol>
        <?php foreach ($articles as $id => $label): ?>
          <li><a href="#<?= e($id) ?>">Article <?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ol>
    </nav>

    <article class="prose">
      <h2 id="article-1">Article I: Name and Registered Office</h2>
      <p>The name of the organisation shall be the Association of Meteorological Professionals of Nigeria (AMPON), herein referred to as “the Association”. The Association will have an office or offices at such place or places as the council may, from time to time, designate.</p>

      <h2 id="article-2">Article II: Objectives</h2>
      <ol>
        <li>To promote the advancement of meteorology and related sciences in Nigeria.</li>
        <li>To facilitate communication and collaboration among meteorological professionals.</li>
        <li>To foster education and training in meteorological sciences.</li>
        <li>To advocate for the interests and rights of meteorological professionals.</li>
        <li>To promote public awareness of meteorology and its importance to society.</li>
        <li>To collaborate with national and international meteorological organisations.</li>
        <li>To provide a medium for members to contribute via research and systems.</li>
        <li>Advising employers of meteorological professionals.</li>
        <li>Advising on government policy implementation.</li>
        <li>Any lawful objectives consistent with the laws of the Federation.</li>
      </ol>

      <h2 id="article-3">Article III: Membership</h2>
      <h3>Section 1: Eligibility</h3>
      <p>Membership is open to individuals and organisations interested in meteorology and related sciences, as well as those who support the objectives of the Association.</p>

      <h3>Section 2: Categories of membership</h3>
      <ul>
        <li><strong>Professional Members:</strong> individuals with formal education or equivalent experience in meteorology or related sciences who have acquired any of the Class IV, Class III, Class II or Class I certificates, with a minimum of six months’ post-training in aviation meteorology. <br><span class="membership-title">Member, Meteorological Professionals of Nigeria — MMPN</span></li>
        <li><strong>Associate Members:</strong> individuals with an interest in meteorology from any field of study or experience who do not meet the requirements for Professional Membership. <br><span class="membership-title">Associate, Meteorological Professionals of Nigeria — AMPN</span></li>
        <li><strong>Student Members:</strong> students currently enrolled in an academic programme related to meteorology or related sciences. <br><span class="membership-title">Associate, Meteorological Professionals of Nigeria — AMPN</span></li>
        <li><strong>Corporate Members:</strong> organisations or companies with an interest in meteorology and the activities of the Association. <br><span class="membership-title">Corporate, Meteorological Professionals of Nigeria — CMPN</span></li>
      </ul>

      <h3>Section 3: Admission</h3>
      <p>Applicants for membership must submit an application to the Membership Committee. Application forms are available online through the Association’s website or online portals that shall be provided from time to time, and offline. Admission requires approval by the National Executive Committee.</p>

      <h3>Section 4: Rights and privileges</h3>
      <ul>
        <li><strong>Professional Members:</strong> right to vote, hold office and participate in all activities.</li>
        <li><strong>Associate Members:</strong> right to participate in activities and hold appointed office, but without voting.</li>
        <li><strong>Student Members:</strong> right to participate in activities, but without voting or holding office.</li>
        <li><strong>Corporate Members:</strong> right to participate in activities, but without voting or holding office.</li>
      </ul>

      <h3>Section 5: Rules of membership</h3>
      <ul>
        <li>No person shall be deprived of membership of the Association on the ground of sex, religious persuasion, political belief or ethnic origin.</li>
        <li>Members are required to pay annual membership dues as determined by the National Executive Committee. A member shall pay his/her contributions to the official and registered account of the Association regularly, or dues shall be deducted from the salary source; shall endeavour to participate fully in the affairs of the Association; and shall refrain from any action which may bring the Association into disrepute.</li>
        <li>Members must actively participate in Association activities and events.</li>
        <li>Membership may be revoked for violations of the Association’s rules or unethical behaviour, following due process.</li>
        <li>A member shall reserve the right to transfer his/her membership from one branch to another as a result of transfer by the employer.</li>
        <li>Each member shall have access to a copy of the constitution after due registration and membership payment. In the event of loss or misplacement, a member shall be required to pay the sum of One Thousand Five Hundred Naira (₦1,500.00), or as shall be determined by the National Executive Committee, for a replacement.</li>
        <li>A member shall have the right to have his/her grievance processed by the Association.</li>
        <li>Any member reserves the right to initiate legal action at his/her own expense for breach of the provisions of the constitution.</li>
      </ul>

      <h2 id="article-4">Article IV: Governance Structure</h2>
      <p>The governance structure consists of:</p>
      <ul>
        <li>Board of Trustees</li>
        <li>National Executive Committee (NEC)</li>
        <li>Zonal Councils</li>
        <li>State Councils</li>
      </ul>
      <h3>Section 1: Board of Trustees</h3>
      <p>The Board of Trustees is responsible for:</p>
      <ul>
        <li>Overseeing the long-term vision and mission of the Association.</li>
        <li>Ensuring financial stability and integrity.</li>
        <li>Evaluating the performance of the National Executive Committee.</li>
        <li>Approving major policies and strategic plans.</li>
        <li>Serving as guardians of the Association’s constitution and bylaws.</li>
      </ul>
      <p>The Board of Trustees for the time being shall have vested in them all real and personal estate and whatever belongs to the Association, and they shall deal with it in such ways as the National Executive Council may direct.</p>
      <h3>Composition</h3>
      <p>The Board of Trustees shall consist of a minimum of five (5) and a maximum of seven (7) trustees. All members whose names appear on the certificate of registration of AMPON are permanent members. Other members of the Board of Trustees shall be elected by the delegate members of the National Executive Committee at the Annual General Meeting of the Association.</p>
      <h3>Terms of office</h3>
      <ul>
        <li>A trustee may be removed from office on the grounds of ill health, unsoundness of mind, removal from the country, or for any other reason he/she is unable or unsuitable to perform the duties of his/her office.</li>
        <li>A trustee can be removed by a two-thirds vote of the delegate members of the National Executive Committee in a vote of no confidence. A new trustee shall be voted in using the same procedure.</li>
        <li>In the event of death, resignation or removal of a trustee from office, the office shall be filled by the next in rank, subject to the approval of the delegate members of the National Executive Committee.</li>
      </ul>

      <div class="callout">Articles V to X are summarised below. Registered members can obtain the complete constitution from the secretariat.</div>

      <h2 id="article-5">Article V: Meetings</h2>
      <p>Provisions on Annual General Meetings, special meetings, quorum and voting.</p>
      <h2 id="article-6">Article VI: Fellowship Award</h2>
      <p>Criteria and approval process for the award of fellowship of the Association.</p>
      <h2 id="article-7">Article VII: Funds of the Association</h2>
      <p>Investment rules, fund structure and allocations.</p>
      <h2 id="article-8">Article VIII: Miscellaneous</h2>
      <p>Strike rules, disciplinary guidelines and the participation of women.</p>
      <h2 id="article-9">Article IX: Amendments</h2>
      <p>Amendments to the constitution require a two-thirds vote.</p>
      <h2 id="article-10">Article X: Dissolution</h2>
      <p>Dissolution of the Association requires majority approval.</p>

      <p class="mt-l muted"><em>This constitution was adopted on <?= e(ORG['adopted']) ?>.</em></p>
    </article>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
