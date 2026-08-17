<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Seed editorial content sourced from Featured_Voices_Profile_Article_Master.
 * Every fact, quote and article paragraph below is transcribed from the
 * approved source material only. Nothing is invented. Company/experience
 * figures not explicitly approved (e.g. Real Estate Masters headcount) are
 * intentionally left out and flagged in admin_notes for verification.
 *
 * This seed enters the exact same pipeline as a live Get Featured
 * submission: it is created as an fv_submission with status "needs_review"
 * and must go through Final Approval before anything publishes.
 */
function fv_get_seed_profiles() {
	return array(

		array(
			'full_name'        => 'Jodi Thompson',
			'title'            => 'Recruitment Director',
			'company'          => 'White & Co.',
			'company_type'     => 'recruitment-talent',
			'experience_label' => '9 years',
			'person_category'  => 'people-hr',
			'headline'         => 'Her Biggest Setback Became The Beginning Of Her Greatest Success.',
			'artwork_tags'     => array( 'Recruitment Leadership', 'Dubai Real Estate', 'Career Rebuild', 'People & Talent', 'White & Co.', 'Resilience', 'Leadership' ),
			'quotes'           => array( 'It is better to live a life you choose than a life you tolerate.' ),
			'key_achievements' => array(
				'Recruitment Director at White & Co. with 9 years of experience.',
				'Lost everything in Dubai during COVID and rebuilt her life and career afterwards.',
				"Story strongly connected to helping other people change their lives through recruitment and opportunity.",
			),
			'admin_notes' => 'Do not invent specific financial/personal details of "lost everything" unless approved. Keep tone human, avoid resilience clichés. Influence reference: Barbara Corcoran.',
			'article_body' => "For Jodi Thompson, the turning point in her Dubai story did not begin with a promotion or a major career win. It began when everything she had built was disrupted during COVID. Losing stability in a city where she had been creating a life forced her to confront what she wanted next, and whether she was willing to rebuild from the ground up.\n\nWhat followed became the defining part of her journey. Rather than allowing the setback to become the final chapter, Jodi rebuilt her career and returned with a clearer understanding of what work, opportunity and personal choice can mean. Recruitment became more than filling positions. It became a way to help other people make decisions that could change the direction of their own lives.\n\nAs Recruitment Director at White & Co., Jodi operates inside one of Dubai real estate's most people-dependent environments. The success of a brokerage is shaped not only by projects and transactions, but by the quality of the people it attracts, develops and retains. Her experience gives her a particularly personal perspective on that responsibility.\n\nHer story also reflects a belief in choosing a life deliberately rather than tolerating one by default. That idea sits naturally beside her work in recruitment, where many candidates are themselves deciding whether to stay comfortable, take a risk, move to Dubai, change companies or pursue a bigger opportunity.\n\nFeatured Voices presents Jodi Thompson not simply as a recruitment professional, but as someone whose biggest setback became the beginning of a stronger chapter. The value of the story is in the contrast: she experienced uncertainty herself, rebuilt, and now works in a role where she helps other people navigate their own next move.",
		),

		array(
			'full_name'        => 'Muhammad Ather Khawaja',
			'title'            => 'Founder & CEO',
			'company'          => 'Footprint Real Estate',
			'company_type'     => 'developers',
			'experience_label' => '18+ years in real estate',
			'person_category'  => 'founders-ceos',
			'headline'         => 'Dubai Does Not Stop. Neither Do I.',
			'artwork_tags'     => array( 'Founder & CEO', 'Footprint Real Estate', '18+ Years', 'Dubai Market', 'Real Estate Leadership', 'Knowledge Sharing', 'Market Resilience' ),
			'quotes'           => array(),
			'key_achievements' => array(
				'Founder & CEO of Footprint Real Estate, also associated with Khamash Group.',
				'Over 18 years of experience in real estate.',
				'Long-term belief in Dubai and the market\'s ability to move forward through difficult cycles.',
			),
			'admin_notes' => 'Do not introduce Sharjah as a major story angle unless explicitly requested. If using the recession/infrastructure client story, only use the exact approved version.',
			'article_body' => "Muhammad Ather Khawaja's real estate journey has been shaped by more than 18 years of watching markets rise, slow, correct and recover. Through those cycles, one conviction has remained consistent: Dubai does not stop.\n\nAs Founder & CEO of Footprint Real Estate, and through his wider business experience, Ather has built his perspective around the fundamentals that continue to attract people and capital to the city. Infrastructure, long-term planning, global connectivity and Dubai's ability to respond quickly to changing conditions all form part of that belief.\n\nExperience through more difficult periods matters because confidence is easy when a market is moving quickly. It is much harder when clients are uncertain, headlines are negative and investors begin questioning whether they should wait. Ather's story is valuable because his view of Dubai was not formed only during a boom. It was tested across cycles.\n\nThat confidence is also connected to knowledge sharing. In a market with constant launches, changing buyer profiles and increasingly global investors, the role of an experienced real estate leader is not simply to sell. It is to help clients and teams understand why the market behaves the way it does and what information actually matters.\n\nFeatured Voices highlights Muhammad Ather Khawaja as a leader whose long-term perspective can be summarised in a simple idea: Dubai keeps moving, and so does he. The story is less about predicting every market turn and more about the discipline of staying informed, staying active and maintaining conviction through changing conditions.",
		),

		array(
			'full_name'        => 'Faiz Riza',
			'title'            => 'Vice President | Sales',
			'company'          => 'DAMAC Properties',
			'company_type'     => 'developers',
			'experience_label' => '20+ years in real estate; 19 years with DAMAC',
			'person_category'  => 'sales',
			'headline'         => 'From Zero To AED 25 Billion In Sales, A 19-Year Journey With DAMAC.',
			'artwork_tags'     => array( 'AED 25B Sales', '19 Years With DAMAC', 'Sales Leadership', 'DAMAC Properties', '20+ Years', 'Client Confidence', 'Loyalty' ),
			'quotes'           => array( 'People buy confidence before they buy a product.' ),
			'key_achievements' => array(
				'Vice President | Sales at DAMAC Properties.',
				'Over 20 years of real estate experience and 19 years with DAMAC.',
				'Approved career sales figure: AED 25 billion.',
			),
			'admin_notes' => 'Use AED 25B, not earlier AED 15B figures. Keep the 19 years with DAMAC as a major prestige point.',
			'article_body' => "In an industry where professionals frequently move between companies, projects and markets, Faiz Riza's 19-year journey with DAMAC Properties immediately stands out. Over that period, his sales career has grown alongside one of Dubai's most recognisable real estate developers, contributing to an approved career sales figure of AED 25 billion.\n\nThe number is significant, but the more revealing part of the story is the consistency behind it. Real estate sales at this scale are not built through one launch, one market cycle or one strong year. They require the ability to keep learning products, understand different buyer profiles, adapt to changing conditions and maintain confidence over a long period of time.\n\nFaiz's philosophy is captured in one line: \"People buy confidence before they buy a product.\" For him, confidence is not simply presentation. It comes from knowing the product, understanding the client and being able to solve the actual problem in front of you.\n\nHis advice to sales professionals follows the same logic. Master the product. Listen more than you speak. Solve problems. These ideas sound simple, but they become much harder to execute consistently when targets are high and the market is competitive.\n\nThe 19-year relationship with DAMAC also adds another dimension to the profile. Long-term loyalty can only remain valuable when it is matched by performance, learning and adaptability. Faiz Riza's Featured Voices story is therefore not only about a large sales number. It is about what can happen when confidence, consistency and product knowledge compound over almost two decades.",
		),

		array(
			'full_name'        => 'Khaldoun A. Shindi',
			'title'            => 'General Manager',
			'company'          => 'Real Estate Masters',
			'company_type'     => 'brokerages',
			'experience_label' => '26 years in the UAE',
			'person_category'  => 'developer-leadership',
			'headline'         => '26 Years In The UAE Taught Me One Thing: Never Bet Against Dubai.',
			'artwork_tags'     => array( '26 Years In UAE', 'General Manager', 'Real Estate Masters', 'AED 1,500 Start', 'Dubai Resilience', 'Hospitality Background', 'Leadership' ),
			'quotes'           => array( "Dubai doesn't just bounce back. It comes back stronger." ),
			'key_achievements' => array(
				'26 years in the UAE.',
				'Began with a starting salary of AED 1,500, arriving with a suitcase and a dream.',
				'Earlier career in hospitality (JW Marriott, Shangri-La, Raffles) then Abu Dhabi Municipality, then real estate.',
			),
			'admin_notes' => 'If company size/transaction claims (150+ multilingual agents, 20+ languages, billions in transactions) are displayed, verify them against current company-approved sources before publication - not confirmed for this seed.',
			'article_body' => "When Khaldoun A. Shindi looks back at 26 years in the UAE, the story begins with an amount that is easy to understand: AED 1,500. That was his starting salary when he arrived with a suitcase, ambition and no guarantee of where the journey would lead.\n\nThe years that followed took him through different industries and environments. Hospitality exposed him to service, international standards and people from around the world, with experience connected to names including JW Marriott, Shangri-La and Raffles. His path also included Abu Dhabi Municipality before moving deeper into real estate.\n\nThose different chapters matter because Khaldoun's view of Dubai was formed over decades rather than a single market cycle. He has seen the UAE change physically, commercially and culturally. He has also watched Dubai face periods when outsiders questioned its momentum, only to return with greater scale and confidence.\n\nHis belief is simple: Dubai does not just bounce back, it comes back stronger. After 26 years, that statement is less a slogan and more a conclusion drawn from experience.\n\nNow, as General Manager at Real Estate Masters, Khaldoun operates in a market far larger and more global than the one he first encountered. Yet the personal lesson behind the journey remains grounded in where it started: a modest salary, a willingness to work, and the ability to keep adapting as the UAE itself evolved.\n\nFeatured Voices documents Khaldoun A. Shindi's story because longevity provides a perspective that short-term success cannot. The remarkable point is not only where he is today. It is that after 26 years of change, he remains willing to bet on Dubai.",
		),

		array(
			'full_name'        => 'Tahir Majithia',
			'title'            => 'Founder',
			'company'          => 'Prime Capital Real Estate',
			'company_type'     => 'brokerages',
			'experience_label' => '20+ years in Dubai real estate',
			'person_category'  => 'founders-ceos',
			'headline'         => 'How This Man Turned Social Media Into AED 500M+ In Property Sales In Just 2 Years.',
			'artwork_tags'     => array( 'AED 500M+ Sales', 'Social Media', 'Prime Capital', '20+ Years', 'Founder', 'Trust', 'Real Estate Marketing' ),
			'quotes'           => array( 'The moment you start thinking about a Plan B, your Plan A becomes weak.' ),
			'key_achievements' => array(
				'Founder of Prime Capital Real Estate, founded in 2021 after COVID.',
				'Over 20 years of Dubai real estate experience.',
				'Over AED 500 million in property sales generated through social media in just 2 years.',
			),
			'admin_notes' => 'Do not reduce the story to "social media influencer" - the point is measurable property sales generated through an education/trust-led content strategy. Prime Capital founding year: 2021.',
			'article_body' => "Every broker uses social media to build followers. Tahir Majithia used it to build more than AED 500 million in property sales in just two years.\n\nThat distinction explains much of his approach to Dubai real estate. After more than two decades in the market, Tahir does not view visibility as an end in itself. The purpose of content is to build trust, educate buyers, communicate market intelligence and create the confidence required for increasingly significant transactions.\n\nHis long-term philosophy also shaped the decision to establish Prime Capital Real Estate in 2021, following the disruption of COVID. Rather than trying to create the appearance of scale immediately, his approach has been to build slowly, strengthen foundations and grow quarter by quarter.\n\nFor Tahir, the strength of a company is not a fancy office or external noise. It is the quality of its brokers, the trust of its clients and the consistency with which it delivers. As transaction sizes increase, that trust becomes even more important.\n\nOne of his strongest beliefs is that the moment you begin thinking seriously about a Plan B, Plan A becomes weaker. It reflects a broader preference for commitment and long-term thinking, especially in difficult markets. Challenging periods, in his view, can remove weaker competition while professionals who understand the market continue showing up.\n\nHe is equally direct about the risks of misinformation. In a market where information spreads quickly across social platforms, brokers and investors need to verify what they are hearing rather than treating every viral claim as fact.\n\nFeatured Voices highlights Tahir Majithia because his story sits at the intersection of traditional real estate experience and modern distribution. The AED 500M+ figure demonstrates what social media can become when credibility, education and commercial strategy are built together.",
		),

		array(
			'full_name'        => 'Farhan Ali',
			'title'            => 'Chairman & Founder',
			'company'          => 'EverNest Real Estate',
			'company_type'     => 'developers',
			'experience_label' => '13 years in Dubai real estate',
			'person_category'  => 'founders-ceos',
			'headline'         => "How This Man Turned International Roadshows Into AED 8B+ In Property Sales.",
			'artwork_tags'     => array( 'AED 8B+ Sales', 'International Roadshows', 'EverNest Real Estate', '13 Years', 'Chairman & Founder', 'Global Investors', 'Pre-Launch Sales' ),
			'quotes'           => array(
				"Success in real estate isn't about chasing transactions. It's about earning trust. The relationships you build today create the opportunities of tomorrow.",
				'Success is built through consistency, integrity and putting people before profits.',
			),
			'key_achievements' => array(
				'Chairman & Founder of EverNest Real Estate; started in Dubai real estate at age 19 in 2013.',
				'Individual property sales achievement: over AED 8 billion.',
				'Career highlights: AED 1.2B+ with DAMAC Properties and AED 1B+ in District One, MBR City.',
				'Known for selling full buildings, full floors and townhouse clusters in pre-launch environments.',
				'International roadshows across African markets (South Africa, Nigeria, Angola and others) before COVID.',
				'Some client relationships grew from one or two deals into AED 500M-700M investment volumes over time.',
			),
			'admin_notes' => 'Use 13 years, not "nearly 20 years." Preferred headline: "How This Man Turned International Roadshows Into AED 8B+ In Property Sales."',
			'article_body' => "This man did not wait for clients to come to Dubai. He took Dubai to them.\n\nFarhan Ali entered Dubai real estate at just 19 years old in 2013. Over the 13 years that followed, he built an individual sales track record exceeding AED 8 billion, with career highlights including more than AED 1.2 billion with DAMAC Properties and over AED 1 billion in District One, MBR City.\n\nHis sales record includes the kind of transactions that require a different level of investor confidence: full buildings, full floors and townhouse clusters, often in pre-launch environments where the buyer is committing before the finished product exists.\n\nOne of the most distinctive parts of Farhan's career has been international roadshows. Before COVID, he spent significant time taking Dubai real estate directly to overseas investors across African markets including South Africa, Nigeria and Angola, alongside other destinations. The objective was not simply to conduct an event. It was to build relationships in markets where confidence in Dubai had to be earned personally.\n\nSome of those relationships began with one or two transactions. Over time, as trust and results accumulated, individual client investment volumes grew into the AED 500 million to AED 700 million range. That progression explains why Farhan describes real estate success as something larger than chasing transactions.\n\nHis philosophy is that the relationships built today create the opportunities of tomorrow. The same principle informs his advice to newcomers: stay patient, stay consistent, keep learning and keep showing up.\n\nNow Chairman & Founder of EverNest Real Estate, Farhan's Featured Voices story connects a major sales number to the behaviour behind it: consistency, international market development, trust and a willingness to meet investors where they are rather than waiting for them to arrive.",
		),

		array(
			'full_name'        => 'Fabio Lombardi',
			'title'            => 'Director & Head of Global Affiliates',
			'company'          => 'Betterhomes',
			'company_type'     => 'brokerages',
			'experience_label' => '19 years in Dubai real estate; 16+ years with Betterhomes',
			'person_category'  => 'international-sales',
			'headline'         => 'How A Hospitality Mindset Built A 19-Year Dubai Real Estate Journey.',
			'artwork_tags'     => array( '19 Years Real Estate', '16+ Years Betterhomes', 'Global Affiliates', 'Hospitality Mindset', 'Client Experience', 'Trust', 'Betterhomes' ),
			'quotes'           => array(
				'People may remember the deal, but they will always remember how you made them feel. Trust, honesty, and consistency are your greatest assets.',
				'Stay humble, keep learning, and always play the long game.',
			),
			'key_achievements' => array(
				'19 years in Dubai real estate; 16+ years with Betterhomes.',
				'Prior background in tourism: hospitality, travel agency, tour operations and aviation.',
				'Director & Head of Global Affiliates at Betterhomes.',
			),
			'admin_notes' => 'Use "19 years in Dubai real estate" and "16+ years with Betterhomes" as separate facts.',
			'article_body' => "Before Fabio Lombardi built a 19-year career in Dubai real estate, his professional foundation was formed in tourism. Hospitality, travel agencies, tour operations and aviation taught him lessons that would later become central to how he works with property clients: service, attention to detail and the importance of a relationship that lasts beyond a single transaction.\n\nThat background became especially relevant when he entered a competitive and continuously evolving Dubai property market. Building a career from scratch meant learning a new industry while preserving the customer-service discipline he already understood.\n\nOver time, Fabio learned to adapt through different market cycles without allowing short-term conditions to change the principles behind his work. He has now spent 16+ years with Betterhomes and serves as Director & Head of Global Affiliates, a role that naturally depends on trust across markets, partners and clients.\n\nHis core lesson is that people may remember the deal, but they will always remember how you made them feel. In a transactional industry, that statement shifts the focus back to the experience surrounding the transaction.\n\nHis advice to newcomers follows the same long-term approach. Do not chase quick commissions. Learn the market. Add value every day. Build genuine relationships. Success, in his view, follows consistency rather than shortcuts.\n\nFeatured Voices highlights Fabio Lombardi because his journey shows how skills developed outside real estate can become a competitive advantage inside it. The hospitality mindset did not disappear when he entered property. It became part of the way he built trust, relationships and a long-term career in Dubai.",
		),

		array(
			'full_name'        => 'Vinay Patel',
			'title'            => 'Co-Founder & COO',
			'company'          => 'Nestwood Realty',
			'company_type'     => 'brokerages',
			'experience_label' => '10 years',
			'person_category'  => 'founders-ceos',
			'headline'         => 'Money Was Never The Motivation. He Built His Business Around People.',
			'artwork_tags'     => array( 'People Over Money', 'Co-Founder & COO', 'Nestwood Realty', '10 Years', 'Leadership', 'Team Growth', 'Purpose', 'People First' ),
			'quotes'           => array(
				'Never chase money, chase purpose, and the money follows. Trust people, but trust wisely. And when in doubt, follow your gut; it\'s rarely wrong.',
				"Fall in love with the work, not the paycheck. Passion compounds. Money doesn't sustain you on the hard days; purpose does.",
				"Growth isn't a milestone; it's a mindset built through people, powered by purpose, and fueled by every journey along the way.",
			),
			'key_achievements' => array(
				'Co-Founder & COO of Nestwood Realty with 10 years of experience.',
				'Believes leadership requires clarity plus empathy and fair, not simply felt, decisions.',
			),
			'admin_notes' => 'Use Co-Founder & COO | Nestwood Realty unless Vinay explicitly asks otherwise. Do not frame primarily as a "10-year career" - the angle is ownership, people and purpose.',
			'article_body' => "For Vinay Patel, business has never been defined by the size of a paycheck. The motivation is the daily hustle, the fact that no two days are the same, and the responsibility of building something real.\n\nAs Co-Founder & COO of Nestwood Realty, he connects ownership with presence. Being an owner, in his view, means showing up for every win, every late night and every setback rather than appearing only when things are going well.\n\nWhat inspires him most is watching people grow. A team member stepping up, taking responsibility or becoming better than they were yesterday represents a form of progress that cannot be measured only through revenue.\n\nHis own leadership development has not been without mistakes. Earlier in his journey, Vinay sometimes allowed emotion to influence judgment when managing people. Experience taught him that good people management requires both clarity and empathy. Decisions have to be fair, not simply based on what feels right in the moment.\n\nThat lesson shaped a wider philosophy: never chase money, chase purpose, and the money follows. Trust people, but trust wisely. When in doubt, follow your gut.\n\nHis advice to newcomers reflects the same thinking: \"Fall in love with the work, not the paycheck. Passion compounds.\" For Vinay, purpose is what sustains a person through the hard days when money alone is not enough motivation.\n\nFeatured Voices presents Vinay Patel through a people-first lens. The point is not that money does not matter in business. It is that, in his story, money is the outcome rather than the reason. The foundation is people, ownership, purpose and the discipline to keep building.",
		),

		array(
			'full_name'        => 'Mariam Mansi',
			'title'            => 'Sales Manager',
			'company'          => '',
			'company_type'     => '',
			'experience_label' => '15 years in real estate; 6 years in Dubai',
			'person_category'  => 'sales',
			'instagram'        => '@mariam.mansi3',
			'headline'         => '15 Years In Real Estate Taught Her One Thing: Trust Is The Real Currency.',
			'artwork_tags'     => array( '15 Years Real Estate', '6 Years Dubai', 'Sales Leadership', 'Luxury Real Estate', 'Premium Investments', 'Trust', 'Relationships' ),
			'quotes'           => array( 'Be your own motivation and build relationships rooted in trust, loyalty, and support.' ),
			'key_achievements' => array(
				'15 years of real estate experience, including 6 years in Dubai.',
				'Background in retail/corporate leasing at a major MENA mall and sales leadership at a leading Dubai developer.',
				'Also a Body Pump Instructor.',
			),
			'admin_notes' => 'Do not name the specific mall or developer unless explicitly approved for publication. Do not invent sales values or awards.',
			'article_body' => "Mariam Mansi's real estate career spans 15 years, including six years in Dubai, and has moved across different parts of the property industry rather than following one narrow path.\n\nHer earlier experience includes retail and corporate leasing in a major MENA mall environment, where relationship management, commercial understanding and client service were central to the role. That foundation later expanded into sales leadership within Dubai's developer market and a stronger focus on luxury real estate and premium investments.\n\nAcross those different environments, one principle has remained consistent: relationships matter. Mariam's own advice is to be your own motivation and build relationships rooted in trust, loyalty and support. In a market where transactions can move quickly, that philosophy places long-term credibility ahead of short-term wins.\n\nHer personal discipline also extends outside work. As a Body Pump Instructor, Mariam brings the same ideas of consistency, routine and self-motivation into another part of her life. The connection is relevant because high-performance sales careers often depend on habits that are built away from the office as much as inside it.\n\nFeatured Voices documents Mariam Mansi's story as one of sustained growth across different real estate functions, with trust as the common thread. The profile is not about a single headline transaction. It is about the professional value created when experience, relationships and personal discipline compound over time.",
		),

		array(
			'full_name'        => 'Omar Hegab',
			'title'            => 'Founder & CEO',
			'company'          => 'Guardians Lux Real Estate',
			'company_type'     => 'brokerages',
			'experience_label' => '5+ years with Emirates Airline before Dubai luxury real estate',
			'person_category'  => 'founders-ceos',
			'instagram'        => '@omarhegab',
			'headline'         => 'From Aviation Service To Dubai Luxury Real Estate.',
			'artwork_tags'     => array( 'Founder & CEO', 'Guardians Lux', 'Luxury Real Estate', 'Emirates Airline', 'Client Experience', 'Service', 'Trust' ),
			'quotes'           => array(),
			'key_achievements' => array(
				'Founder & CEO of Guardians Lux Real Estate.',
				'More than 5 years with Emirates Airline before entering real estate.',
				'Focus on the Dubai luxury real estate segment.',
			),
			'admin_notes' => 'Do not invent the dates of his Emirates tenure or specific transaction achievements unless supplied later.',
			'article_body' => "Before Omar Hegab built Guardians Lux Real Estate, part of his professional foundation was formed in aviation. More than five years with Emirates Airline placed him inside an environment where service standards, consistency and customer experience are not optional details. They are part of the product.\n\nThat background created a natural bridge into luxury real estate. High-value property clients may be buying an asset, but the way they are advised, understood and looked after can shape the entire experience. For Omar, service and trust therefore became more than soft skills. They became business principles.\n\nAs Founder & CEO of Guardians Lux Real Estate, his profile sits at the intersection of luxury property and hospitality-level client care. The move from aviation to real estate also reflects a broader pattern seen across Dubai: professionals bringing service disciplines from global industries into a property market that increasingly competes for international clients.\n\nFeatured Voices highlights Omar Hegab not simply because he founded a luxury real estate company, but because the earlier chapter helps explain the operating mindset behind it. The service culture learned in aviation continues to inform how he approaches trust, relationships and the client experience in Dubai real estate.",
		),

		array(
			'full_name'        => 'Arash Zad',
			'title'            => 'Dubai Legal Consultant',
			'company'          => '',
			'company_type'     => 'legal',
			'experience_label' => '22+ years',
			'person_category'  => 'legal-finance',
			'headline'         => '22+ Years In Real Estate Disputes Taught Him One Rule: Prevention Costs Less Than Litigation.',
			'artwork_tags'     => array( '22+ Years', 'Legal Consultant', 'Real Estate Disputes', 'Business Disputes', 'Litigation', 'Investor Protection', 'Legal Advisory' ),
			'quotes'           => array( 'Prevention is cheaper than litigation.' ),
			'key_achievements' => array(
				'22+ years of experience across real estate disputes, business disputes and litigation.',
				'Serves investors, brokers, owners, buyers, sellers and landlords.',
			),
			'admin_notes' => 'Do not invent law-firm affiliations, court cases, dispute values, qualifications or regulatory licences. Earlier partial source noted layout direction "Arash Zad | Dubai Legal Consultant | With 22+ Years of Experience"; the more complete profile below takes precedence per editorial policy while the earlier note is preserved here for revision history. Treat published content as profile/editorial material, not personalised legal advice.',
			'article_body' => "In Dubai real estate, legal advice is often sought only after a disagreement has already become expensive. Arash Zad's 22+ years of experience across real estate disputes, business disputes and litigation have led him to a simpler view: prevention is cheaper than litigation.\n\nThat principle is especially relevant in a market involving investors, brokers, owners, buyers, sellers and landlords, each entering transactions with different responsibilities and expectations. Problems that appear to be commercial can quickly become legal when agreements, obligations or communication are unclear.\n\nArash's role therefore extends beyond resolving disputes. His profile direction emphasises helping people understand risk earlier, before a conflict reaches the stage where time, money and relationships are lost.\n\nThe second part of his philosophy is equally important: focus on relationships, not transactions. Real estate is often presented through deals and numbers, but legal disputes frequently reveal what happens when the human and contractual sides of those deals are not managed carefully.\n\nFeatured Voices highlights Arash Zad as part of the wider group of professionals shaping Dubai real estate beyond sales and development. Legal consultants are part of the market's infrastructure, helping protect confidence by making responsibilities clearer and disputes more manageable when they do arise.",
		),
	);
}
